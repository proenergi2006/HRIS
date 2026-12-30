<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\HR\EmployeeSalaryComponent;
use App\Models\HR\LeaveBalance;
use App\Models\HR\SalaryComponent;
use App\Models\TerminationRequest;
use App\Services\Payroll\SeveranceCalculator;
use Illuminate\Http\Request;

/** Kalkulator pesangon / UPMK / UPH (PP 35/2021) dan kompensasi PKWT, terhubung ke Final Settlement offboarding. */
class SeveranceController extends Controller
{
    public function show(Request $request, Employee $employee)
    {
        $termination = TerminationRequest::where('employee_id', $employee->id)->latest('id')->first();
        $calc = app(SeveranceCalculator::class);

        $defaultWage = $this->monthlyWage($employee);
        $end = $request->input('end_date', optional($termination?->effective_date ?? $termination?->last_working_date)->format('Y-m-d') ?? now()->format('Y-m-d'));
        $leaveLeft = (float) LeaveBalance::where('employee_id', $employee->id)->where('year', (int) substr($end, 0, 4))
            ->whereHas('leaveType', fn ($q) => $q->where('name', 'like', '%Tahunan%'))
            ->get()->sum(fn ($b) => max(0, $b->allocated + $b->carried_days - $b->used));

        $isPkwtEnd = $termination?->termination_type === 'pkwt_end';
        $reasonDefault = match ($termination?->termination_type) {
            'retirement' => 'retirement', 'deceased' => 'death', 'dismissal' => 'violation', default => 'resign',
        };

        $input = [
            'mode'       => $request->input('mode', $isPkwtEnd ? 'pkwt' : 'phk'),
            'reason'     => $request->input('reason', $reasonDefault),
            'start_date' => $request->input('start_date', optional($employee->start_date)->format('Y-m-d')),
            'end_date'   => $end,
            'wage'       => (int) preg_replace('/\D/', '', (string) $request->input('wage', $defaultWage)),
            'leave_days' => (float) $request->input('leave_days', $leaveLeft),
            'other_uph'  => (int) preg_replace('/\D/', '', (string) $request->input('other_uph', 0)),
        ];

        $result = null;
        if ($input['start_date'] && $input['end_date'] && $input['wage'] > 0 && $input['end_date'] >= $input['start_date']) {
            if ($input['mode'] === 'pkwt') {
                $t = $calc->tenure($input['start_date'], $input['end_date']);
                $comp = $calc->pkwtCompensation($t['total_months'], $input['wage']);
                $leavePay = (int) round($input['leave_days'] * $input['wage'] / 25);
                $result = ['mode' => 'pkwt', 'tenure' => $t, 'compensation' => $comp, 'leave_pay' => $leavePay,
                    'other_uph' => $input['other_uph'], 'total' => $comp + $leavePay + $input['other_uph']];
            } else {
                $result = ['mode' => 'phk'] + $calc->calculate($input['reason'], $input['start_date'], $input['end_date'], $input['wage'], $input['leave_days'], $input['other_uph']);
            }
        }

        return view('hr.severance.show', ['employee' => $employee, 'termination' => $termination, 'input' => $input, 'result' => $result,
            'reasons' => SeveranceCalculator::REASONS, 'defaultWage' => $defaultWage]);
    }

    /** Simpan hasil hitung ke Final Settlement (nominal + rincian) pada TerminationRequest terakhir. */
    public function apply(Request $request, Employee $employee)
    {
        $termination = TerminationRequest::where('employee_id', $employee->id)->latest('id')->firstOrFail();
        $data = $request->validate(['amount' => 'required|integer|min:0', 'notes' => 'required|string|max:2000']);
        $termination->update(['final_settlement_amount' => $data['amount'], 'final_settlement_notes' => $data['notes']]);

        return redirect()->route('hr.offboarding.show', $employee)->with('status', __('Hasil perhitungan pesangon disimpan ke Final Settlement.'));
    }

    /** Upah sebulan = Gaji Pokok (struktur gaji karyawan) + Tunjangan Jabatan (master Jabatan). */
    private function monthlyWage(Employee $employee): int
    {
        $gajiPokokId = SalaryComponent::where('name', 'Gaji Pokok')->value('id');
        $base = (int) EmployeeSalaryComponent::where('employee_id', $employee->id)->where('salary_component_id', $gajiPokokId)->value('amount');

        return $base + (int) ($employee->position?->tunjangan_jabatan ?? 0);
    }
}
