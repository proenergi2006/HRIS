<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\HR\BpjsRate;
use App\Models\HR\PayrollPeriod;
use App\Models\HR\PayrollSetting;
use App\Models\HR\PayrollSlip;
use App\Models\HR\SalaryComponent;
use App\Services\Payroll\BpjsCalculator;
use Illuminate\Http\Request;

/** Tarif BPJS per tahun/PT, rekap setoran bulanan (porsi karyawan + perusahaan), dan pengaturan payroll legal. */
class BpjsController extends Controller
{
    private const FIELDS = ['jht_employee', 'jht_company', 'jp_employee', 'jp_company', 'jp_wage_cap', 'jkk_company',
        'jkm_company', 'kes_employee', 'kes_company', 'kes_wage_cap', 'min_wage'];

    public function index(Request $request)
    {
        $companies = Company::where('is_active', true)->orderBy('name')->get();
        $companyId = $request->filled('company_id') ? (int) $request->company_id : null;
        $year      = (int) $request->get('year', now()->year);
        $rate      = BpjsRate::forCompany($companyId, $year);
        $periods   = PayrollPeriod::with('company')->where('year', $year)->orderByDesc('month')->get();
        $settings  = ['workweek_days' => PayrollSetting::get('workweek_days', '5'), 'pay_day' => PayrollSetting::get('pay_day', ''), 'overtime_mode' => PayrollSetting::get('overtime_mode', 'legal')];

        return view('hr.bpjs.index', compact('companies', 'companyId', 'year', 'rate', 'periods', 'settings'));
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'company_id' => 'nullable|exists:companies,id', 'year' => 'required|integer|between:2020,2100',
            'jht_employee' => 'required|numeric|min:0|max:100', 'jht_company' => 'required|numeric|min:0|max:100',
            'jp_employee' => 'required|numeric|min:0|max:100', 'jp_company' => 'required|numeric|min:0|max:100',
            'jp_wage_cap' => 'required|string', 'jkk_company' => 'required|numeric|min:0|max:100', 'jkm_company' => 'required|numeric|min:0|max:100',
            'kes_employee' => 'required|numeric|min:0|max:100', 'kes_company' => 'required|numeric|min:0|max:100',
            'kes_wage_cap' => 'required|string', 'min_wage' => 'nullable|string',
        ]);
        foreach (['jp_wage_cap', 'kes_wage_cap', 'min_wage'] as $k) {
            $data[$k] = isset($data[$k]) && $data[$k] !== '' ? (int) preg_replace('/\D/', '', $data[$k]) : null;
        }
        $data['company_id'] = $data['company_id'] ?: null;
        BpjsRate::updateOrCreate(['company_id' => $data['company_id'], 'year' => $data['year']], $data);

        return redirect()->route('hr.bpjs.index', ['company_id' => $data['company_id'], 'year' => $data['year']])->with('success', __('Tarif BPJS disimpan.'));
    }

    public function saveSettings(Request $request)
    {
        $d = $request->validate(['workweek_days' => 'required|in:5,6', 'overtime_mode' => 'required|in:legal,flat', 'pay_day' => 'nullable|integer|between:1,31']);
        PayrollSetting::put('workweek_days', $d['workweek_days']);
        PayrollSetting::put('overtime_mode', $d['overtime_mode']);
        PayrollSetting::put('pay_day', isset($d['pay_day']) ? (string) $d['pay_day'] : null);

        return back()->with('success', __('Pengaturan payroll disimpan.'));
    }

    /** Samakan komponen potongan BPJS Kesehatan & Jaminan Pensiun (porsi karyawan) dengan tarif tahun ini. */
    public function applyToComponents(Request $request)
    {
        $companyId = $request->filled('company_id') ? (int) $request->company_id : null;
        $rate = BpjsRate::forCompany($companyId, (int) $request->input('year', now()->year));
        $n = 0;
        $n += SalaryComponent::where('name', 'BPJS Kesehatan')->update(['rate_percent' => $rate->kes_employee, 'salary_cap' => $rate->kes_wage_cap]);
        $n += SalaryComponent::where('name', 'Jaminan Pensiun')->update(['rate_percent' => $rate->jp_employee, 'salary_cap' => $rate->jp_wage_cap]);

        return back()->with('success', __('Komponen potongan BPJS Kesehatan & Jaminan Pensiun disamakan dengan tarif (:n komponen).', ['n' => $n]));
    }

    /** Rekap setoran bulanan per periode payroll. */
    public function recap(Request $request, PayrollPeriod $period)
    {
        [$rows, $totals, $rate] = $this->buildRecap($period);

        if ($request->get('format') === 'csv') {
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['NIP', 'Nama', 'Upah BPJS', 'JHT Karyawan', 'JHT Perusahaan', 'JP Karyawan', 'JP Perusahaan', 'JKK', 'JKM',
                    'Kesehatan Karyawan', 'Kesehatan Perusahaan', 'Total Karyawan', 'Total Perusahaan', 'Potongan di Slip', 'Selisih', 'Catatan']);
                foreach ($rows as $r) {
                    $c = $r['calc'];
                    fputcsv($out, [$r['nip'], $r['name'], $r['wage'], $c['jht_employee'], $c['jht_company'], $c['jp_employee'], $c['jp_company'],
                        $c['jkk_company'], $c['jkm_company'], $c['kes_employee'], $c['kes_company'], $c['employee_total'], $c['company_total'],
                        $r['deducted'], $r['deducted'] - $c['employee_total'], $r['below_min'] ? 'Di bawah UMK/UMP acuan' : '']);
                }
                fclose($out);
            }, 'rekap-bpjs-' . $period->year . '-' . str_pad($period->month, 2, '0', STR_PAD_LEFT) . '.csv', ['Content-Type' => 'text/csv']);
        }

        return view('hr.bpjs.recap', compact('period', 'rows', 'totals', 'rate'));
    }

    /** @return array{0:array,1:array,2:BpjsRate} */
    private function buildRecap(PayrollPeriod $period): array
    {
        $rate = BpjsRate::forCompany($period->company_id, (int) $period->year);
        $calc = app(BpjsCalculator::class);
        $slips = PayrollSlip::with(['employee', 'details'])->where('payroll_period_id', $period->id)->get();
        $rows = [];
        $totals = array_fill_keys(['wage', 'employee_total', 'company_total', 'jamsostek_total', 'deducted'], 0);

        foreach ($slips as $slip) {
            $amt = fn (string $n, string $t = 'allowance') => (int) $slip->details->where('component_name', $n)->where('type', $t)->sum('amount');
            $wage = $amt('Gaji Pokok') + $amt('Tunjangan Jabatan');
            $c = $calc->calculate($wage, $rate->toArray());
            $deducted = $amt('BPJS Kesehatan', 'deduction') + $amt('Jaminan Pensiun', 'deduction') + $amt('BPJS Ketenagakerjaan', 'deduction');
            $rows[] = ['nip' => $slip->employee?->nip, 'name' => $slip->employee?->name, 'wage' => $wage, 'calc' => $c, 'deducted' => $deducted,
                'below_min' => $rate->min_wage && $wage > 0 && $wage < $rate->min_wage];
            $totals['wage'] += $wage; $totals['deducted'] += $deducted;
            foreach (['employee_total', 'company_total', 'jamsostek_total'] as $k) $totals[$k] += $c[$k];
            foreach ($c as $k => $v) $totals[$k] = ($totals[$k] ?? 0) + (in_array($k, ['employee_total', 'company_total', 'jamsostek_total']) ? 0 : $v);
        }
        usort($rows, fn ($a, $b) => strcmp((string) $a['name'], (string) $b['name']));

        return [$rows, $totals, $rate];
    }
}
