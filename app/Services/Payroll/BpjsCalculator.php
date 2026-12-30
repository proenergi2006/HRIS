<?php

namespace App\Services\Payroll;

/** Iuran BPJS Ketenagakerjaan & Kesehatan — porsi karyawan dan perusahaan, lengkap dengan batas upah. */
class BpjsCalculator
{
    /**
     * @param array<string,float|int> $rate  kolom tabel bpjs_rates
     * @return array<string,int>
     */
    public function calculate(int $wage, array $rate): array
    {
        $jpBase  = min($wage, (int) $rate['jp_wage_cap']);
        $kesBase = min($wage, (int) $rate['kes_wage_cap']);
        $r = fn (float $pct, int $base) => (int) round($pct / 100 * $base);

        $out = [
            'jht_employee' => $r($rate['jht_employee'], $wage),
            'jht_company'  => $r($rate['jht_company'], $wage),
            'jp_employee'  => $r($rate['jp_employee'], $jpBase),
            'jp_company'   => $r($rate['jp_company'], $jpBase),
            'jkk_company'  => $r($rate['jkk_company'], $wage),
            'jkm_company'  => $r($rate['jkm_company'], $wage),
            'kes_employee' => $r($rate['kes_employee'], $kesBase),
            'kes_company'  => $r($rate['kes_company'], $kesBase),
        ];
        $out['employee_total'] = $out['jht_employee'] + $out['jp_employee'] + $out['kes_employee'];
        $out['company_total']  = $out['jht_company'] + $out['jp_company'] + $out['jkk_company'] + $out['jkm_company'] + $out['kes_company'];
        $out['jamsostek_total'] = $out['jht_employee'] + $out['jht_company'] + $out['jp_employee'] + $out['jp_company'] + $out['jkk_company'] + $out['jkm_company'];

        return $out;
    }
}
