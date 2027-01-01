<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\PayrollPeriod;
use App\Services\PayrollReadiness;

/** Cek kesiapan sebelum generate payroll (data gaji, absensi, persetujuan tertunda, pengaturan). */
class PayrollReadinessController extends Controller
{
    public function show(PayrollPeriod $period, PayrollReadiness $svc)
    {
        $period->load('company');

        return view('hr.payroll.readiness', ['period' => $period, 'res' => $svc->run($period)]);
    }
}
