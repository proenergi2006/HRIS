<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\HR\AttendanceRecord;
use App\Models\HR\LeaveRequest;
use App\Models\HR\PayrollSetting;
use App\Models\HR\PublicHoliday;
use App\Models\HR\RosterEntry;
use App\Models\Perdin\PerdinRequest;
use Illuminate\Support\Carbon;

/**
 * Menyambungkan cuti ke absensi dan membuat alpha otomatis.
 *
 *  1. Cuti disetujui → baris absensi berstatus cuti/sakit/izin untuk tiap hari kerja dalam rentang cuti.
 *  2. Hari kerja tanpa scan, tanpa cuti, tanpa perdin → alpha (ditandai catatan "Alpha otomatis" supaya bisa ditarik kembali).
 *
 * Pengaman alpha:
 *  - hanya untuk tanggal sebelum hari ini;
 *  - hanya untuk PT+tanggal yang SUDAH ada scan masuk dari siapa pun (tanda data mesin sudah ditarik/diimpor) —
 *    kalau belum, semua karyawan akan salah jadi alpha;
 *  - tidak menyentuh baris yang sudah ada (scan/manual); scan yang datang belakangan otomatis menimpa alpha otomatis.
 * Hari kerja = jadwal roster bila karyawan punya roster di rentang itu; kalau tidak, Senin–Jumat (atau Senin–Sabtu
 * sesuai pengaturan) di luar libur nasional/cuti bersama.
 */
class AttendanceAutoFill
{
    public const AUTO_NOTE = 'Alpha otomatis (tidak ada scan/izin)';

    /** Nama jenis cuti → status absensi. */
    public static function statusForLeaveType(?string $name): string
    {
        $n = mb_strtolower((string) $name);

        return match (true) {
            str_contains($n, 'sakit') => 'sakit',
            str_contains($n, 'izin')  => 'izin',
            default                   => 'cuti',
        };
    }

    /** Cuti yang baru disetujui → isi absensi. @return int jumlah baris dibuat/diubah */
    public function syncLeaveRequest(LeaveRequest $leave, bool $dry = false): int
    {
        $leave->loadMissing('leaveType', 'employee');
        $employee = $leave->employee;
        if (! $employee || $leave->status !== 'approved') {
            return 0;
        }
        $start = Carbon::parse($leave->start_date);
        $end   = Carbon::parse($leave->end_date);
        $status = self::statusForLeaveType($leave->leaveType?->name);
        $holidays = PublicHoliday::between($start, $end);
        $workweek = $this->workweek();
        $rosterWork = $this->rosterWorkDays($employee->id, $start, $end);

        $n = 0;
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $date = $d->toDateString();
            if (! $this->isWorkday($date, $holidays, $workweek, $rosterWork)) {
                continue;
            }
            $rec = AttendanceRecord::where('employee_id', $employee->id)->where('date', $date)->first();
            if ($rec && ! ($rec->status === 'alpha' || in_array($rec->status, ['cuti', 'sakit', 'izin'], true)) ) {
                continue; // sudah ada scan hadir/telat — jangan ditimpa
            }
            $n++;
            if (! $dry) {
                AttendanceRecord::updateOrCreate(
                    ['employee_id' => $employee->id, 'date' => $date],
                    ['company_id' => $employee->company_id, 'status' => $status, 'source' => 'manual',
                     'late_minutes' => 0, 'early_leave_minutes' => 0, 'overtime_minutes' => 0,
                     'notes' => 'Cuti #' . $leave->id . ' — ' . ($leave->leaveType?->name ?? '')]
                );
            }
        }

        return $n;
    }

    /** Cuti disetujui dalam rentang yang belum tercermin di absensi (mis. cuti lama sebelum fitur ini). */
    public function syncApprovedLeaves(Carbon $from, Carbon $to, ?int $companyId = null, bool $dry = false): int
    {
        $q = LeaveRequest::with('leaveType', 'employee')->where('status', 'approved')
            ->whereDate('start_date', '<=', $to)->whereDate('end_date', '>=', $from);
        if ($companyId) {
            $q->whereHas('employee', fn ($e) => $e->where('company_id', $companyId));
        }
        $n = 0;
        foreach ($q->get() as $leave) {
            $n += $this->syncLeaveRequest($leave, $dry);
        }

        return $n;
    }

    /**
     * Buat alpha. @return array{created:int,skipped_no_data:int,days:array<string,int>}
     */
    public function fillAlpha(Carbon $from, Carbon $to, ?int $companyId = null, bool $dry = false): array
    {
        $to = $to->copy()->min(now()->subDay()->endOfDay());
        $result = ['created' => 0, 'skipped_no_data' => 0, 'days' => []];
        if ($from->gt($to)) {
            return $result;
        }

        $holidays = PublicHoliday::between($from, $to);
        $workweek = $this->workweek();

        // Tanggal+PT yang datanya sudah masuk (ada scan masuk dari siapa pun).
        $dataDays = AttendanceRecord::whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->whereNotNull('check_in')
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->get(['company_id', 'date'])
            ->mapWithKeys(fn ($r) => [$r->company_id . '|' . Carbon::parse($r->date)->toDateString() => true]);

        $employees = Employee::where('is_active', true)->where('employment_status', '!=', 'mitra')
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))->get();

        $existing = AttendanceRecord::whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get(['employee_id', 'date'])
            ->mapWithKeys(fn ($r) => [$r->employee_id . '|' . Carbon::parse($r->date)->toDateString() => true]);

        $perdin = PerdinRequest::where('status', 'approved')
            ->whereDate('departure_date', '<=', $to)->whereDate('return_date', '>=', $from)->get(['user_id', 'departure_date', 'return_date']);

        foreach ($employees as $emp) {
            $rosterWork = $this->rosterWorkDays($emp->id, $from, $to);
            $trips = $perdin->where('user_id', $emp->user_id);
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $date = $d->toDateString();
                if ($emp->start_date && $date < Carbon::parse($emp->start_date)->toDateString()) continue;
                if ($emp->contract_end_date && $date > Carbon::parse($emp->contract_end_date)->toDateString()) continue;
                if (isset($existing[$emp->id . '|' . $date])) continue;
                if (! $this->isWorkday($date, $holidays, $workweek, $rosterWork)) continue;
                if ($emp->user_id && $trips->contains(fn ($t) => $date >= Carbon::parse($t->departure_date)->toDateString() && $date <= Carbon::parse($t->return_date)->toDateString())) continue;
                if (! isset($dataDays[$emp->company_id . '|' . $date])) {
                    $result['skipped_no_data']++;
                    continue;
                }
                $result['created']++;
                $result['days'][$date] = ($result['days'][$date] ?? 0) + 1;
                if (! $dry) {
                    AttendanceRecord::create(['employee_id' => $emp->id, 'company_id' => $emp->company_id, 'date' => $date,
                        'status' => 'alpha', 'source' => 'manual', 'notes' => self::AUTO_NOTE]);
                }
            }
        }
        ksort($result['days']);

        return $result;
    }

    /** Tarik kembali alpha otomatis (mis. data mesin ternyata belum lengkap). */
    public function clearAutoAlpha(Carbon $from, Carbon $to, ?int $companyId = null, bool $dry = false): int
    {
        $q = AttendanceRecord::where('status', 'alpha')->where('notes', self::AUTO_NOTE)->whereNull('check_in')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId));

        return $dry ? $q->count() : $q->delete();
    }

    // ── internal ──

    private function workweek(): int
    {
        return (int) PayrollSetting::get('workweek_days', '5') === 6 ? 6 : 5;
    }

    /** Daftar tanggal kerja menurut roster (null bila karyawan tidak punya roster di rentang itu). @return array<string,bool>|null */
    private function rosterWorkDays(int $employeeId, Carbon $from, Carbon $to): ?array
    {
        $rows = RosterEntry::where('employee_id', $employeeId)->whereBetween('work_date', [$from->toDateString(), $to->toDateString()])->get();
        if ($rows->isEmpty()) {
            return null;
        }

        return $rows->whereNotNull('shift_id')->mapWithKeys(fn ($r) => [Carbon::parse($r->work_date)->toDateString() => true])->all();
    }

    private function isWorkday(string $date, array $holidays, int $workweek, ?array $rosterWork): bool
    {
        if ($rosterWork !== null) {
            return isset($rosterWork[$date]);
        }

        return Carbon::parse($date)->dayOfWeekIso <= $workweek && ! isset($holidays[$date]);
    }
}
