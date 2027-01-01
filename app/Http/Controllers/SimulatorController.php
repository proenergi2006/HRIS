<?php

namespace App\Http\Controllers;

use App\Models\HR\BpjsRate;
use App\Models\HR\PayrollSlip;
use App\Services\Payroll\BpjsCalculator;
use App\Services\Payroll\Pph21Calculator;
use Illuminate\Http\Request;

/** Simulator take-home: perkiraan BPJS + PPh21 (TER) + gaji bersih untuk angka bruto tertentu. Hanya perkiraan. */
class SimulatorController extends Controller
{
    public function index(Request $request)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, __('Akun Anda belum terhubung ke data karyawan.'));

        $last = PayrollSlip::where('employee_id', $employee->id)->whereHas('period', fn ($q) => $q->where('status', 'closed'))->latest('id')->first();
        $base = (int) preg_replace('/\D+/', '', (string) $request->query('gross', ''));
        if ($base <= 0 && $last) {
            $base = (int) round((float) $last->gross_salary);
        }
        $pct = max(-50, min(200, (float) str_replace(',', '.', (string) $request->query('pct', '10'))));

        $result = null;
        if ($base > 0) {
            try {
                $rate = BpjsRate::forCompany($employee->company_id, now()->year)->toArray();
            } catch (\Throwable) {
                $rate = null;
            }
            $scenario = (int) round($base * (1 + $pct / 100));
            $result = ['now' => $this->calc($employee, $base, $rate), 'new' => $this->calc($employee, $scenario, $rate)];
        }

        return view('simulator.index', compact('base', 'pct', 'result', 'last'));
    }

    private function calc($employee, int $gross, ?array $rate): array
    {
        $bpjs = $rate ? app(BpjsCalculator::class)->calculate($gross, $rate)['employee_total'] : 0;
        $pph = app(Pph21Calculator::class)->calculate($employee, $gross);

        return ['gross' => $gross, 'bpjs' => $bpjs, 'pph' => $pph['amount'], 'rate' => $pph['rate_percent'], 'net' => $gross - $bpjs - $pph['amount']];
    }
}
