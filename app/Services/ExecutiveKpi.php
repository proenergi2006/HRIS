<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\HR\AttendanceRecord;
use App\Models\TerminationRequest;
use App\Models\User;

/** Baris KPI eksekutif di dashboard HR: nilai sekarang + pembanding bulan lalu bila bisa dihitung murah. */
class ExecutiveKpi
{
    public function build(?int $companyId, User $user): array
    {
        $emp = fn () => Employee::query()->when($companyId, fn ($q, $c) => $q->where('company_id', $c));
        $monthStart = now()->startOfMonth();

        $headcount = $emp()->where('is_active', true)->count();
        $joined    = $emp()->whereBetween('start_date', [$monthStart->toDateString(), now()->toDateString()])->count();
        $left      = TerminationRequest::where('status', 'approved')
            ->whereBetween('effective_date', [$monthStart->toDateString(), now()->endOfMonth()->toDateString()])
            ->when($companyId, fn ($q, $c) => $q->where('company_id', $c))->count();

        $sepYtd   = TerminationRequest::where('status', 'approved')->whereYear('effective_date', now()->year)
            ->when($companyId, fn ($q, $c) => $q->where('company_id', $c))->count();
        $turnover = $headcount > 0 ? round($sepYtd / $headcount * 100, 1) : null;

        $alpha     = $this->alphaRate($companyId, $monthStart, now());
        $alphaPrev = $this->alphaRate($companyId, $monthStart->copy()->subMonth(), $monthStart->copy()->subDay());

        $soon = $emp()->where('is_active', true)->where('employment_status', 'contract')
            ->whereBetween('contract_end_date', [now()->toDateString(), now()->addDays(30)->toDateString()])->count();
        $overdue = $emp()->where('is_active', true)->where('employment_status', 'contract')
            ->whereDate('contract_end_date', '<', now()->toDateString())->count();

        $engine  = app(ApprovalEngine::class);
        $pending = $engine->pendingStepsFor($user)->limit(200)->get()->filter(fn ($s) => $engine->canActOn($s, $user))->count();

        return [
            'headcount' => ['value' => $headcount, 'joined' => $joined, 'left' => $left],
            'turnover'  => ['value' => $turnover, 'separations' => $sepYtd],
            'alpha'     => ['value' => $alpha, 'prev' => $alphaPrev, 'delta' => ($alpha !== null && $alphaPrev !== null) ? round($alpha - $alphaPrev, 1) : null],
            'contracts' => ['soon' => $soon, 'overdue' => $overdue],
            'approvals' => ['value' => $pending],
        ];
    }

    private function alphaRate(?int $companyId, $from, $to): ?float
    {
        $base = AttendanceRecord::query()->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->when($companyId, fn ($q, $c) => $q->where('company_id', $c));
        $total = (clone $base)->count();

        return $total > 0 ? round((clone $base)->where('status', 'alpha')->count() / $total * 100, 1) : null;
    }
}
