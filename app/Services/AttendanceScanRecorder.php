<?php

namespace App\Services;

use App\Models\AttendancePermit;
use App\Models\Employee;
use App\Models\HR\AttendanceDevice;
use App\Models\HR\AttendanceRecord;
use App\Models\HR\RosterEntry;
use Illuminate\Support\Carbon;

class AttendanceScanRecorder
{
    /** Jeda minimum scan masuk -> scan pulang; kurang dari ini dianggap satu "gugus" scan (tap ganda). */
    public const MIN_GAP_MINUTES = 120;

    /** Kode status_scan yang bukan absen masuk/pulang (istirahat masuk/keluar) — diabaikan. */
    private const IGNORED_STATUS = ['2', '3'];

    private const LOCKED_STATUS = ['izin', 'sakit', 'cuti', 'libur'];

    /**
     * Cari karyawan dari pin mesin. Pin unik per CABANG: kalau mesin terdaftar ke cabang,
     * pencarian dibatasi ke cabang itu (dua mesin di satu cabang berbagi pin yang sama);
     * kalau hanya ke PT, dibatasi ke PT itu.
     */
    public static function findEmployee(string $pin, ?AttendanceDevice $device = null): ?Employee
    {
        $q = Employee::where('finger_id', $pin);
        if ($device?->branch_id) {
            $q->where('branch_id', $device->branch_id);
        } elseif ($device?->company_id) {
            $q->where('company_id', $device->company_id);
        }
        return $q->first();
    }

    /**
     * Simpan satu scan (webhook spontan ATAU hasil tarik get_attlog). Aturan:
     *  - status_scan dari mesin TIDAK dipercaya. Scan paling awal = masuk, paling akhir = pulang,
     *    asal berjarak >= MIN_GAP_MINUTES. Hasil tidak bergantung urutan kedatangan scan.
     *  - Kalau semua scan hari itu berdekatan (satu gugus) dan hanya ada satu "sisi", sisi itu
     *    ditentukan dari posisinya terhadap tengah jam kerja: sebelum tengah = masuk saja
     *    (lupa scan pulang), sesudah tengah = pulang saja (lupa scan masuk).
     *  - Terlambat / pulang cepat memperhitungkan shift roster (fallback 08:00-17:00) dan
     *    izin datang siang / pulang cepat yang sudah disetujui.
     *  - Jam dipakai apa adanya (jam lokal mesin/cabang), tanpa konversi zona waktu.
     * Return null kalau pin tidak dikenali, atau AttendanceRecord kalau berhasil.
     */
    public static function record(string $pin, string $scanDateTime, string $statusScan, ?string $photoUrl = null, ?AttendanceDevice $device = null): ?AttendanceRecord
    {
        $employee = self::findEmployee($pin, $device);
        if (! $employee) {
            return null;
        }

        $scan = Carbon::parse($scanDateTime);
        $date = $scan->toDateString();

        $existing = AttendanceRecord::where('employee_id', $employee->id)->where('date', $date)->first();

        if (in_array($statusScan, self::IGNORED_STATUS, true)) {
            return $existing;
        }

        // Kumpulkan waktu yang sudah ada + scan baru ('H:i' => foto), lalu tentukan ulang masuk/pulang.
        $points = [];
        if ($existing?->check_in)  { $points[substr($existing->check_in, 0, 5)]  = ['photo' => $existing->photo_url, 'device' => $existing->check_in_device_id]; }
        if ($existing?->check_out) { $points[substr($existing->check_out, 0, 5)] = ['photo' => $existing->check_out_photo_url, 'device' => $existing->check_out_device_id]; }
        $key = $scan->format('H:i');
        $points[$key] = [
            'photo'  => $photoUrl ?: ($points[$key]['photo'] ?? null),
            'device' => $device?->id ?? ($points[$key]['device'] ?? null),
        ];
        ksort($points);

        $ctx = self::dayContext($employee->id, $date);
        [$in, $out] = self::classify(array_keys($points), $date, $ctx);

        $fields = [
            'company_id'          => $employee->company_id,
            'source'              => 'mesin',
            'check_in'            => $in,
            'photo_url'           => $in ? ($points[$in]['photo'] ?? null) : null,
            'check_in_device_id'  => $in ? ($points[$in]['device'] ?? null) : null,
            'check_out'           => $out,
            'check_out_photo_url' => $out ? ($points[$out]['photo'] ?? null) : null,
            'check_out_device_id' => $out ? ($points[$out]['device'] ?? null) : null,
        ];

        // Status izin/sakit/cuti/libur yang sudah diisi manual tidak ditimpa.
        if (! $existing || ! in_array($existing->status, self::LOCKED_STATUS, true)) {
            $fields += self::derive($ctx, $in, $out);
            if ($ctx['shift']) {
                $fields['shift_id']        = $ctx['shift']->id;
                $fields['scheduled_start'] = $ctx['shift']->start_time;
                $fields['scheduled_end']   = $ctx['shift']->end_time;
            }
            if ($ctx['permits'] && ! $existing?->notes) {
                $fields['notes'] = self::permitNote($ctx['permits']);
            }
        }

        return AttendanceRecord::updateOrCreate(
            ['employee_id' => $employee->id, 'date' => $date],
            $fields
        );
    }

    /** Hitung ulang terlambat / pulang cepat baris yang sudah ada (mis. izin disetujui belakangan). */
    public static function refreshDay(int $employeeId, string $date): void
    {
        $rec = AttendanceRecord::where('employee_id', $employeeId)->where('date', $date)->first();
        if (! $rec || (! $rec->check_in && ! $rec->check_out) || in_array($rec->status, self::LOCKED_STATUS, true)) {
            return;
        }
        $ctx    = self::dayContext($employeeId, $date);
        $fields = self::derive(
            $ctx,
            $rec->check_in ? substr($rec->check_in, 0, 5) : null,
            $rec->check_out ? substr($rec->check_out, 0, 5) : null
        );
        if ($ctx['permits'] && ! $rec->notes) {
            $fields['notes'] = self::permitNote($ctx['permits']);
        }
        $rec->update($fields);
    }

    // ───────────────────────── internal ─────────────────────────

    /** Shift hari itu + izin yang disetujui -> batas efektif masuk & pulang (menit dari 00:00). */
    private static function dayContext(int $employeeId, string $date): array
    {
        $shift   = RosterEntry::where('employee_id', $employeeId)->where('work_date', $date)->first()?->shift;
        $permits = AttendancePermit::where('employee_id', $employeeId)->where('date', $date)
            ->where('status', 'approved')->get()->keyBy('type');

        $crosses = (bool) $shift?->crosses_midnight;
        $start   = $shift ? $shift->startMinutes() : 8 * 60;
        $end     = $shift ? $shift->endMinutes() : 17 * 60;

        if ($p = $permits->get(AttendancePermit::DATANG)) {
            $start = max($start, self::mins($p->timeLabel()));
        }
        if ($p = $permits->get(AttendancePermit::PULANG)) {
            $end = min($end, self::mins($p->timeLabel()));
        }

        return [
            'shift'   => $shift,
            'permits' => $permits->all(),
            'start'   => $start,
            'end'     => $end,
            'grace'   => $shift?->late_grace_minutes ?? 0,
            'crosses' => $crosses,
        ];
    }

    /** @return array{0:?string,1:?string} [jam masuk, jam pulang] */
    private static function classify(array $times, string $date, array $ctx): array
    {
        $first = $times[0];
        $last  = end($times);

        $gap = Carbon::parse("$date $last")->diffInMinutes(Carbon::parse("$date $first"), true);
        if ($last !== $first && $gap >= self::MIN_GAP_MINUTES) {
            return [$first, $last];
        }

        // Satu gugus scan. Shift lewat tengah malam: pertahankan perilaku sederhana (masuk saja).
        if ($ctx['crosses']) {
            return [$first, null];
        }

        $boundary = intdiv($ctx['start'] + max($ctx['end'], $ctx['start']), 2);

        return self::mins($first) < $boundary ? [$first, null] : [null, $last];
    }

    /** Status, menit terlambat & pulang cepat dari jam masuk/pulang. */
    private static function derive(array $ctx, ?string $in, ?string $out): array
    {
        $late = $in ? max(0, self::mins($in) - $ctx['start'] - $ctx['grace']) : 0;

        $early = 0;
        if ($in && $out && ! $ctx['crosses']) {
            $early = max(0, $ctx['end'] - self::mins($out));
        }

        return [
            'status'              => $late > 0 ? 'telat' : 'hadir',
            'late_minutes'        => $late,
            'early_leave_minutes' => $early,
        ];
    }

    private static function permitNote(array $permits): string
    {
        return collect($permits)
            ->map(fn (AttendancePermit $p) => $p->typeLabel() . ' jam ' . $p->timeLabel() . ' (disetujui)')
            ->implode('; ');
    }

    private static function mins(string $hhmm): int
    {
        [$h, $m] = explode(':', $hhmm);
        return (int) $h * 60 + (int) $m;
    }
}
