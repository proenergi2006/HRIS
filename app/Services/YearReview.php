<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\HR\AttendanceRecord;
use App\Models\HR\Kudos;
use App\Models\HR\LeaveRequest;
use App\Models\HR\PayrollSlip;

/** Ringkasan setahun ala "Wrapped" untuk satu karyawan. */
class YearReview
{
    public function for(Employee $e, int $year): array
    {
        $att = AttendanceRecord::where('employee_id', $e->id)->whereYear('date', $year)->get(['status', 'late_minutes']);
        $present = $att->whereIn('status', ['hadir', 'telat'])->count();
        $late = $att->where('status', 'telat')->count();

        $leaveDays = (float) LeaveRequest::where('employee_id', $e->id)->whereIn('status', ['approved', 'approved_hr'])
            ->whereYear('start_date', $year)->sum('total_days');

        $received = Kudos::where('to_employee_id', $e->id)->whereYear('created_at', $year);
        $given = Kudos::where('from_employee_id', $e->id)->whereYear('created_at', $year)->where('category', '!=', 'birthday')->count();
        $topCat = (clone $received)->where('category', '!=', 'birthday')->selectRaw('category, count(*) c')->groupBy('category')->orderByDesc('c')->first();

        $slips = PayrollSlip::where('employee_id', $e->id)->whereHas('period', fn ($q) => $q->where('year', $year)->where('status', 'closed'))->count();

        $end = \Carbon\Carbon::create($year, 12, 31);
        $tenureYears = $e->start_date ? (int) $e->start_date->diffInYears($end) : null;
        $tenureMonths = $e->start_date ? (int) $e->start_date->copy()->addYears((int) $tenureYears)->diffInMonths($end) : null;

        return [
            'year' => $year,
            'has_data' => $att->isNotEmpty() || $leaveDays > 0 || (clone $received)->exists() || $given > 0,
            'present' => $present,
            'late' => $late,
            'ontime_pct' => $present > 0 ? (int) round(($present - $late) / $present * 100) : null,
            'leave_days' => $leaveDays,
            'kudos_received' => (clone $received)->where('category', '!=', 'birthday')->count(),
            'kudos_given' => $given,
            'wishes' => (clone $received)->where('category', 'birthday')->count(),
            'top_category' => $topCat ? (Kudos::$categoryLabels[$topCat->category] ?? $topCat->category) : null,
            'slips' => $slips,
            'tenure_years' => $tenureYears,
            'tenure_months' => $tenureMonths,
        ];
    }
}
