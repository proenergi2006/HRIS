<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Employee;
use App\Models\HR\BonusPayment;
use App\Models\HR\PayrollSlip;
use App\Models\HR\SalaryComponent;
use App\Services\Payroll\Pph21Annual;
use App\Services\Payroll\Pph21Calculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/**
 * Bukti Potong PPh21 tahunan — format ringkas internal (bukan replika Form 1721-A1 resmi).
 * Menjumlahkan bruto kena pajak + PPh21 yang dipotong dari slip gaji yang sudah closed
 * dalam 1 tahun pajak + pajak bonus taxable. Untuk arsip & referensi karyawan.
 */
class BuktiPotongController extends Controller
{
    public function index(Request $request)
    {
        $companies = Company::where('is_active', true)->orderBy('name')->get();
        $companyId = (int) $request->get('company_id', $companies->first()?->id);
        $year      = (int) $request->get('year', now()->year - 1);

        $rows = $this->build($companyId, $year);
        $company = $companies->firstWhere('id', $companyId);

        return view('hr.payroll.bukti-potong.index', compact('companies', 'companyId', 'year', 'rows', 'company'));
    }

    /** ESS: karyawan unduh bukti potong tahunan miliknya sendiri. */
    public function myPdf(Request $request, int $year)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, __('Akun Anda belum terhubung ke data karyawan.'));
        $company = Company::findOrFail($employee->company_id);

        return $this->pdf($company, $employee, $year);
    }

    public function pdf(Company $company, Employee $employee, int $year)
    {
        abort_unless($employee->company_id === $company->id, 404);

        $rows = $this->build($company->id, $year);
        $data = collect($rows)->firstWhere('employee_id', $employee->id);
        abort_unless($data, 404, __('Tidak ada data pajak untuk karyawan/tahun ini.'));

        $pdf = Pdf::loadView('hr.payroll.bukti-potong.pdf', [
            'company'  => $company,
            'employee' => $employee,
            'year'     => $year,
            'data'     => $data,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('bukti-potong-pph21-' . $employee->nip . '-' . $year . '.pdf');
    }

    /** Data tahunan per karyawan dalam kolom ala 1721-A1 — bahan input/unggah e-Bupot/Coretax oleh Finance. */
    public function annualCsv(Request $request)
    {
        $companyId = (int) $request->get('company_id');
        $year      = (int) $request->get('year', now()->year - 1);
        $company   = Company::findOrFail($companyId);
        $rows      = $this->build($companyId, $year);

        return response()->streamDownload(function () use ($rows, $company) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['NPWP Pemotong', 'Nama Pemotong', 'NIP', 'NPWP Penerima', 'Nama', 'Status PTKP', 'Masa Awal', 'Masa Akhir', 'Jumlah Masa',
                'Penghasilan Bruto Gaji/Tunjangan', 'Bonus/Insentif Bruto', 'Total Bruto', 'Biaya Jabatan', 'Iuran Pensiun/JHT', 'Penghasilan Neto',
                'PTKP', 'PKP', 'PPh21 Terutang Setahun', 'PPh21 Telah Dipotong', 'Kurang/(Lebih) Potong', 'Catatan']);
            foreach ($rows as $r) {
                $a = $r['annual'];
                fputcsv($out, [$company->npwp, $company->name, $r['employee']->nip, $r['employee']->npwp_number, $r['employee']->name, $r['ptkp_status'],
                    $r['month_from'], $r['month_to'], $r['period_count'], $r['bruto_taxable'], $r['bonus_gross'], $a['gross'], $a['biaya_jabatan'], $a['pension'],
                    $a['neto'], $a['ptkp'], $a['pkp'], $r['pph_terutang'], $r['pph21'], $r['selisih'],
                    $r['has_npwp'] ? '' : 'Tanpa NPWP: tarif +20%']);
            }
            fclose($out);
        }, 'pph21-tahunan-' . $company->code . '-' . $year . '.csv', ['Content-Type' => 'text/csv']);
    }

    /** @return array<int, array<string, mixed>> */
    private function build(int $companyId, int $year): array
    {
        $taxableComponentIds = SalaryComponent::where('is_taxable', true)->pluck('id')->all();

        $slips = PayrollSlip::with(['employee', 'details', 'period'])
            ->whereHas('period', fn ($q) => $q
                ->where('company_id', $companyId)->where('year', $year)->where('status', 'closed'))
            ->get();

        $bonusRows = BonusPayment::query()
            ->selectRaw('employee_id, SUM(tax_amount) as tax, SUM(gross_amount) as gross')
            ->whereHas('period', fn ($q) => $q
                ->where('company_id', $companyId)->whereYear('payment_date', $year)->where('is_taxable', true))
            ->groupBy('employee_id')
            ->get()->keyBy('employee_id');

        $calc = app(Pph21Calculator::class);
        $result = [];

        foreach ($slips->groupBy('employee_id') as $employeeId => $empSlips) {
            $employee = $empSlips->first()->employee;
            if (! $employee) {
                continue;
            }

            $brutoTaxable = 0;
            $pension      = 0;
            $pph21        = 0;
            $months       = [];

            foreach ($empSlips as $slip) {
                $months[] = (int) $slip->period->month;
                foreach ($slip->details as $d) {
                    if ($d->type === 'allowance' && $d->salary_component_id && in_array($d->salary_component_id, $taxableComponentIds)) {
                        $brutoTaxable += (int) $d->amount;
                    }
                    if ($d->type === 'deduction' && in_array($d->component_name, ['Jaminan Pensiun', 'BPJS Ketenagakerjaan', 'Jaminan Hari Tua (JHT)'], true)) {
                        $pension += (int) $d->amount;
                    }
                    if ($d->type === 'deduction' && $d->component_name === 'Potongan PPh 21') {
                        $pph21 += (int) $d->amount;
                    }
                }
            }

            $bonusTax     = (int) ($bonusRows[$employeeId]->tax ?? 0);
            $bonusGross   = (int) ($bonusRows[$employeeId]->gross ?? 0);
            $pph21        += $bonusTax;

            sort($months);
            // Rincian setahun ala 1721-A1: bruto (slip + bonus kena pajak) − biaya jabatan − iuran pensiun/JHT − PTKP → PKP → pajak terutang.
            $ptkpStatus = $calc->resolvePtkpStatus($employee);
            $annual = app(Pph21Annual::class)->annualTax($brutoTaxable + $bonusGross, $pension, $ptkpStatus, max(1, count($months)), ! empty($employee->npwp_number));
            $result[] = [
                'bonus_gross'   => $bonusGross,
                'pension'       => $pension,
                'annual'        => $annual,
                'pph_terutang'  => $annual['tax'],
                'selisih'       => $annual['tax'] - $pph21,   // + kurang potong, − lebih potong
                'has_npwp'      => ! empty($employee->npwp_number),
                'employee_id'   => $employeeId,
                'employee'      => $employee,
                'bruto_taxable' => $brutoTaxable,
                'bonus_tax'     => $bonusTax,
                'pph21'         => $pph21,
                'ptkp_status'   => $calc->resolvePtkpStatus($employee),
                'month_from'    => $months ? $months[0] : null,
                'month_to'      => $months ? end($months) : null,
                'period_count'  => count($months),
            ];
        }

        usort($result, fn ($a, $b) => strcmp($a['employee']->name, $b['employee']->name));

        return $result;
    }
}
