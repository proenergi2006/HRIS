<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\HR\AttendanceRecord;
use App\Models\HR\BpjsRate;
use App\Models\HR\LeaveRequest;
use App\Models\HR\PayrollPeriod;
use App\Models\HR\PayrollSetting;
use App\Models\HR\PublicHoliday;
use App\Models\AttendancePermit;
use App\Models\OvertimeRequest;
use Illuminate\Support\Facades\DB;

/**
 * Pemeriksaan kesiapan sebelum generate payroll. Setiap cek: status ok|warn|fail,
 * jumlah temuan, daftar nama contoh, dan tautan untuk memperbaiki.
 */
class PayrollReadiness
{
    /** @return array{checks:array<int,array>,fail:int,warn:int,ok:int,ready:bool} */
    public function run(PayrollPeriod $period): array
    {
        $start = $period->cutoffStart();
        $end = $period->cutoffEnd();
        $emps = fn () => Employee::query()->where('is_active', true)->where('company_id', $period->company_id);
        $names = fn ($q) => (clone $q)->orderBy('name')->limit(8)->pluck('name')->all();
        $checks = [];
        $add = function (string $key, string $label, string $status, int $count, array $sample = [], ?string $url = null, string $hint = '') use (&$checks) {
            $checks[] = compact('key', 'label', 'status', 'count', 'sample', 'url', 'hint');
        };

        $total = $emps()->count();
        $add('employees', __('Karyawan aktif pada PT ini'), $total > 0 ? 'ok' : 'fail', $total, [], route('appraisal.employees.index'), $total ? '' : __('Tidak ada karyawan aktif — payroll tidak menghasilkan slip.'));

        // --- Data dasar gaji ---
        $noBank = $emps()->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('employee_bank_accounts')->whereColumn('employee_bank_accounts.employee_id', 'employees.id')->where('employee_bank_accounts.is_active', true));
        $add('bank', __('Karyawan tanpa rekening bank aktif'), $noBank->count() ? 'fail' : 'ok', $noBank->count(), $names($noBank), route('hr.data-quality'), __('File transfer gaji tidak bisa dibuat tanpa rekening.'));

        $noSalary = $emps()->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('employee_salary_components')->whereColumn('employee_salary_components.employee_id', 'employees.id'));
        $add('salary', __('Karyawan tanpa struktur gaji'), $noSalary->count() ? 'fail' : 'ok', $noSalary->count(), $names($noSalary), route('hr.payroll.salary.index'), __('Gaji pokok akan terhitung nol.'));

        $noKtp = $emps()->whereNull('ktp_number');
        $add('ktp', __('Karyawan tanpa No. KTP'), $noKtp->count() ? 'warn' : 'ok', $noKtp->count(), $names($noKtp), route('hr.data-quality'));

        $noNpwp = $emps()->whereNull('npwp_number');
        $add('npwp', __('Karyawan tanpa NPWP (PPh21 tarif lebih tinggi)'), $noNpwp->count() ? 'warn' : 'ok', $noNpwp->count(), $names($noNpwp), route('hr.data-quality'));

        // --- Absensi pada rentang cut-off ---
        $noAtt = $emps()->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('attendance_records')->whereColumn('attendance_records.employee_id', 'employees.id')->whereBetween('attendance_records.date', [$start->toDateString(), $end->toDateString()]));
        $add('attendance', __('Karyawan tanpa data absensi pada periode ini'), $noAtt->count() ? 'warn' : 'ok', $noAtt->count(), $names($noAtt), route('hr.attendance.index'), __('Impor absensi atau jalankan isi otomatis sebelum generate.'));

        $peopleIds = $emps()->pluck('id');
        $pendingLeave = LeaveRequest::whereIn('employee_id', $peopleIds)->whereIn('status', ['pending', 'submitted', 'approved_manager'])->whereDate('start_date', '<=', $end)->whereDate('end_date', '>=', $start);
        $add('leave', __('Cuti belum diputuskan pada periode ini'), $pendingLeave->count() ? 'warn' : 'ok', $pendingLeave->count(), [], route('approval.inbox.index'), __('Cuti yang belum disetujui bisa membuat absensi dihitung alpha.'));

        $pendingOt = OvertimeRequest::whereIn('employee_id', $peopleIds)->where('status', 'pending')->whereBetween('date', [$start->toDateString(), $end->toDateString()]);
        $add('overtime', __('Lembur belum diputuskan pada periode ini'), $pendingOt->count() ? 'warn' : 'ok', $pendingOt->count(), [], route('approval.inbox.index'));

        $pendingPermit = AttendancePermit::whereIn('employee_id', $peopleIds)->where('status', 'pending')->whereBetween('date', [$start->toDateString(), $end->toDateString()]);
        $add('permit', __('Izin datang/pulang belum diputuskan'), $pendingPermit->count() ? 'warn' : 'ok', $pendingPermit->count(), [], route('approval.inbox.index'));

        $alpha = AttendanceRecord::whereIn('employee_id', $peopleIds)->whereBetween('date', [$start->toDateString(), $end->toDateString()])->where('status', 'alpha')->count();
        $add('alpha', __('Catatan alpha pada periode ini (periksa sebelum memotong gaji)'), $alpha ? 'warn' : 'ok', $alpha, [], route('hr.attendance.index'));

        // --- Pengaturan ---
        $rate = BpjsRate::where('year', $period->year)->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $period->company_id))->exists();
        $add('bpjs', __('Tarif BPJS tahun :y', ['y' => $period->year]), $rate ? 'ok' : 'warn', $rate ? 0 : 1, [], route('hr.bpjs.index'), $rate ? '' : __('Belum ada tarif untuk tahun ini — memakai tarif bawaan.'));

        $hol = PublicHoliday::whereYear('date', $period->year)->count();
        $add('holidays', __('Kalender libur nasional :y', ['y' => $period->year]), $hol ? 'ok' : 'warn', $hol ? 0 : 1, [], route('hr.holidays.index'), $hol ? '' : __('Hari kerja tidak memperhitungkan libur nasional.'));

        $payDay = PayrollSetting::get('pay_day');
        $add('payday', __('Tanggal gajian diisi'), $payDay ? 'ok' : 'warn', $payDay ? 0 : 1, [], route('hr.bpjs.index'), $payDay ? '' : __('Hitung mundur gajian di dashboard tidak akan tampil.'));

        $prevOpen = PayrollPeriod::where('company_id', $period->company_id)->where('status', '!=', 'closed')->where('id', '!=', $period->id)
            ->where(fn ($q) => $q->where('year', '<', $period->year)->orWhere(fn ($w) => $w->where('year', $period->year)->where('month', '<', $period->month)))->count();
        $add('prev', __('Periode sebelumnya belum ditutup'), $prevOpen ? 'warn' : 'ok', $prevOpen, [], route('hr.payroll.index'));

        $counts = array_count_values(array_column($checks, 'status'));

        return ['checks' => $checks, 'fail' => $counts['fail'] ?? 0, 'warn' => $counts['warn'] ?? 0, 'ok' => $counts['ok'] ?? 0, 'ready' => ($counts['fail'] ?? 0) === 0];
    }
}
