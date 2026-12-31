<?php

namespace App\Services;

use App\Models\Approval\ApprovalRequest;
use App\Models\Employee;
use App\Models\HR\AttendanceRecord;
use App\Models\HR\LeaveRequest;
use App\Models\TerminationRequest;
use Illuminate\Support\Carbon;

/** Data ringkasan SDM mingguan (lintas PT) untuk email pimpinan. */
class HrWeeklyDigest
{
    public function build(?Carbon $asOf = null): array
    {
        $today = ($asOf ?? now())->copy()->startOfDay();
        $weekAgo = $today->copy()->subDays(7);

        $active = Employee::where('is_active', true);
        $headcount = (clone $active)->count();

        $joined = Employee::whereBetween('start_date', [$weekAgo->toDateString(), $today->toDateString()])->orderBy('start_date')->get(['name', 'start_date']);
        $left = TerminationRequest::with('employee:id,name')->where('status', 'approved')
            ->whereBetween('effective_date', [$weekAgo->toDateString(), $today->toDateString()])->get();

        $contracts = (clone $active)->where('employment_status', 'contract')
            ->whereBetween('contract_end_date', [$today->toDateString(), $today->copy()->addDays(30)->toDateString()])
            ->orderBy('contract_end_date')->limit(15)->get(['name', 'contract_end_date']);
        $overdue = (clone $active)->where('employment_status', 'contract')->whereDate('contract_end_date', '<', $today->toDateString())->count();

        $birthdays = (clone $active)->whereNotNull('birth_date')->get(['name', 'birth_date'])
            ->map(function ($e) use ($today) {
                $next = $e->birth_date->copy()->year($today->year)->startOfDay();
                if ($next->lt($today)) {
                    $next->addYear();
                }

                return ['name' => $e->name, 'date' => $next, 'in' => (int) $today->diffInDays($next)];
            })->filter(fn ($r) => $r['in'] <= 7)->sortBy('in')->values();

        $onLeave = LeaveRequest::whereIn('status', ['approved', 'approved_hr'])
            ->whereDate('start_date', '<=', $today->copy()->addDays(7))->whereDate('end_date', '>=', $today)->distinct('employee_id')->count('employee_id');

        $att = AttendanceRecord::whereBetween('date', [$weekAgo->toDateString(), $today->copy()->subDay()->toDateString()]);
        $attTotal = (clone $att)->count();
        $alphaRate = $attTotal > 0 ? round((clone $att)->where('status', 'alpha')->count() / $attTotal * 100, 1) : null;

        return [
            'period'      => $weekAgo->format('d M') . ' – ' . $today->format('d M Y'),
            'headcount'   => $headcount,
            'joined'      => $joined,
            'left'        => $left,
            'contracts'   => $contracts,
            'overdue'     => $overdue,
            'birthdays'   => $birthdays,
            'onLeave'     => $onLeave,
            'alphaRate'   => $alphaRate,
            'approvalsPending' => ApprovalRequest::where('status', 'pending')->count(),
        ];
    }
}
