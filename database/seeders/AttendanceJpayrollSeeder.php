<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\HR\AttendanceRecord;
use Illuminate\Database\Seeder;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Impor rekap absensi hasil export JPayroll / Attendance Management ("Alll pe.xlsx").
 *
 *   ATT_DRY_RUN=1 php artisan db:seed --class=AttendanceJpayrollSeeder   # simulasi, tidak menyimpan
 *   php artisan db:seed --class=AttendanceJpayrollSeeder                  # eksekusi
 *
 * Data sudah tertanam (database/seeders/data/attendance-jpayroll-2026-12.php) — tidak perlu file Excel.
 * Opsional: ATT_EXCEL=/path/file.xlsx untuk membaca export JPayroll lain.
 *
 * Kolom dipakai: AC-No (= employees.finger_id), Name, Date (dd/mm/yyyy), On duty, Off duty, Clock In, Clock Out,
 * Late, Early (format "HH.MM"), Absent, OT Time. Semua sheet dibaca.
 *
 * Aturan:
 *  - Karyawan dicari lewat finger_id = AC-No DAN nama mirip (min. 1 kata sama, bukan hanya pin); bila tidak ada
 *    yang cocok dicoba lewat nama persis. Tidak ketemu = dilewati & dilaporkan.
 *  - Absent=True -> status alpha (ATT_SKIP_ABSENT=1 untuk melewatkannya; hati-hati: alpha memotong gaji di payroll).
 *  - Ada jam masuk/pulang -> hadir/telat (telat bila Late > 0). Baris tanpa jam & bukan Absent dilewati.
 *  - Baris existing berstatus izin/sakit/cuti/libur TIDAK ditimpa. Baris source=import di-upsert.
 *  - Baris yang sudah ada dari mesin/manual TIDAK ditimpa (ATT_OVERWRITE=1 untuk menimpa).
 *  - Lembur (OT Time) TIDAK diimpor kecuali ATT_IMPORT_OT=1, karena overtime_minutes bisa terbaca payroll.
 */
class AttendanceJpayrollSeeder extends Seeder
{
    private const LOCKED = ['izin', 'sakit', 'cuti', 'libur'];

    /** Pemetaan manual "pin|nama di JPayroll" => NIP di sistem, untuk nama yang ejaannya beda. */
    private const ALIAS = [
        '98|Garry Farel Salsabila' => 'PE-1100436',
        '213|Eni' => 'PE-1100144',
        '235|Rama' => 'PE-1100484',
    ];

    public function run(): void
    {
        $dry = (bool) env('ATT_DRY_RUN', false);
        $skipAbsent = (bool) env('ATT_SKIP_ABSENT', false);
        $withOt = (bool) env('ATT_IMPORT_OT', false);
        $overwrite = (bool) env('ATT_OVERWRITE', false);

        $cache = [];
        $stat = ['hadir' => 0, 'telat' => 0, 'alpha' => 0, 'locked' => 0, 'kosong' => 0, 'ada' => 0];
        $missing = [];
        $dates = [];

        foreach ($this->source() as [$pin, $name, $date, $in, $out, $on, $off, $late, $early, $ot, $absent]) {
            if (! $in && ! $out && (! $absent || $skipAbsent)) { $stat['kosong']++; continue; }

            $emp = $cache[$pin . '|' . $name] ??= $this->findEmployee($pin, $name);
            if (! $emp) { $missing[$pin . ' ' . $name] = ($missing[$pin . ' ' . $name] ?? 0) + 1; continue; }

            $status = ($in || $out) ? ($late > 0 ? 'telat' : 'hadir') : 'alpha';

            $existing = AttendanceRecord::where('employee_id', $emp->id)->where('date', $date)->first();
            if ($existing && in_array($existing->status, self::LOCKED, true)) { $stat['locked']++; continue; }
            // Baris hasil mesin/manual yang sudah ada tidak ditimpa (kecuali ATT_OVERWRITE=1).
            if ($existing && $existing->source !== 'import' && ! $overwrite) { $stat['ada']++; continue; }

            $stat[$status]++;
            $dates[] = $date;
            if ($dry) { continue; }

            $fields = [
                'company_id' => $emp->company_id,
                'check_in' => $in ? $in . ':00' : null,
                'check_out' => $out ? $out . ':00' : null,
                'scheduled_start' => $on ? $on . ':00' : null,
                'scheduled_end' => $off ? $off . ':00' : null,
                'status' => $status,
                'late_minutes' => $status === 'alpha' ? 0 : $late,
                'early_leave_minutes' => $status === 'alpha' ? 0 : $early,
                'source' => 'import',
                'notes' => $status === 'alpha' ? 'Absent (impor JPayroll)' : ($existing->notes ?? null),
            ];
            if ($withOt) { $fields['overtime_minutes'] = $ot; }

            AttendanceRecord::updateOrCreate(['employee_id' => $emp->id, 'date' => $date], $fields);
        }

        $range = $dates ? min($dates) . ' s/d ' . max($dates) : '-';
        $this->command?->info(($dry ? '[SIMULASI, tidak disimpan] ' : '')
            . "Hadir {$stat['hadir']}, telat {$stat['telat']}, alpha {$stat['alpha']}; dilewati: {$stat['locked']} berstatus izin/sakit/cuti/libur, {$stat['kosong']} tanpa data, {$stat['ada']} sudah ada dari mesin/manual (tidak ditimpa). Periode {$range}.");
        foreach ($missing as $who => $n) { $this->command?->warn("Karyawan tidak ditemukan: {$who} ({$n} baris)"); }
    }

    /** Pin harus cocok DAN nama mirip (minimal 1 kata sama) — mencegah salah tempel bila finger_id bentrok antar cabang. */
    private function findEmployee(string $pin, string $name): ?Employee
    {
        if ($nip = self::ALIAS[$pin . '|' . $name] ?? null) {
            return Employee::where('nip', $nip)->first();
        }
        $tok = fn (string $s) => array_values(array_filter(
            preg_split('/\s+/', preg_replace('/[^a-z0-9 ]/', ' ', mb_strtolower($s))),
            fn ($w) => mb_strlen($w) > 2
        ));
        $similar = fn (Employee $e) => (bool) array_intersect($tok($e->name), $tok($name));

        $byPin = Employee::where('finger_id', $pin)->get()->filter($similar);
        if ($byPin->count() === 1) { return $byPin->first(); }
        if ($byPin->count() > 1) {
            $exact = $byPin->first(fn ($e) => mb_strtolower(trim($e->name)) === mb_strtolower($name));

            return $exact;
        }
        $byName = Employee::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])->get();

        return $byName->count() === 1 ? $byName->first() : null;
    }

    /**
     * Sumber baris: ATT_EXCEL=/path/file.xlsx bila diset (format export JPayroll), selain itu data bawaan
     * database/seeders/data/attendance-jpayroll-2026-12.php.
     *
     * @return iterable<array>  [pin, nama, Y-m-d, masuk HH:MM, pulang HH:MM, jadwal masuk, jadwal pulang, telat, pulang cepat, lembur, absent]
     */
    private function source(): iterable
    {
        $path = env('ATT_EXCEL');
        if (! $path) { yield from require database_path('seeders/data/attendance-jpayroll-2026-12.php'); return; }
        if (! is_file($path)) { $this->command?->error("File tidak ditemukan: {$path}"); return; }

        foreach (Excel::toArray(new \stdClass, $path) as $rows) {
            $h = array_map(fn ($x) => rtrim(strtolower(trim((string) $x)), '. '), array_shift($rows) ?? []);
            $c = [];
            foreach (['ac-no', 'name', 'date', 'on duty', 'off duty', 'clock in', 'clock out', 'late', 'early', 'absent', 'ot time'] as $k) {
                $c[$k] = array_search($k, $h, true);
            }
            if ($c['ac-no'] === false || $c['date'] === false) { continue; }
            foreach ($rows as $r) {
                if (! preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', trim((string) ($r[$c['date']] ?? '')), $d)) { continue; }
                $t = function ($v) { return preg_match('/^(\d{1,2})[.:](\d{2})/', trim((string) $v), $m) ? sprintf('%02d:%02d', $m[1], $m[2]) : null; };
                $mn = function ($v) { return preg_match('/^(\d{1,2})[.:](\d{2})/', trim((string) $v), $m) ? (int) $m[1] * 60 + (int) $m[2] : 0; };
                yield [
                    trim((string) $r[$c['ac-no']]), trim((string) $r[$c['name']]), sprintf('%04d-%02d-%02d', $d[3], $d[2], $d[1]),
                    $t($r[$c['clock in']] ?? null), $t($r[$c['clock out']] ?? null), $t($r[$c['on duty']] ?? null), $t($r[$c['off duty']] ?? null),
                    $mn($r[$c['late']] ?? null), $mn($r[$c['early']] ?? null), $mn($r[$c['ot time']] ?? null),
                    strtolower(trim((string) ($r[$c['absent']] ?? ''))) === 'true' ? 1 : 0,
                ];
            }
        }
    }
}
