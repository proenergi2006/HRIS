<?php

namespace App\Services\Payroll;

/**
 * PPh21 tahunan — metode progresif Pasal 17 UU PPh (UU HPP) untuk rekonsiliasi masa pajak terakhir (Desember).
 * Kelas murni (tanpa database) supaya mudah dites. Angka dalam rupiah bulat.
 *
 * Langkah: bruto setahun − biaya jabatan (5%, maks 500 rb/bulan) − iuran pensiun/JHT karyawan = neto;
 * neto − PTKP = PKP (dibulatkan ke bawah ribuan); PKP × tarif progresif; dikurangi PPh21 yang sudah dipotong
 * Januari–November = PPh21 Desember (negatif = kelebihan potong).
 */
class Pph21Annual
{
    public const PTKP_SELF = 54_000_000;
    public const PTKP_MARRIED = 4_500_000;
    public const PTKP_DEPENDENT = 4_500_000;

    /** Lapisan tarif Pasal 17 ayat (1) huruf a: [batas atas PKP, tarif]. */
    public const BRACKETS = [
        [60_000_000, 0.05],
        [250_000_000, 0.15],
        [500_000_000, 0.25],
        [5_000_000_000, 0.30],
        [PHP_INT_MAX, 0.35],
    ];

    public function ptkp(string $status): int
    {
        [$base, $dep] = array_pad(explode('/', strtoupper($status)), 2, '0');
        $ptkp = self::PTKP_SELF + ($base === 'K' ? self::PTKP_MARRIED : 0);

        return $ptkp + min(3, max(0, (int) $dep)) * self::PTKP_DEPENDENT;
    }

    public function progressiveTax(int $pkp): int
    {
        $tax = 0;
        $lower = 0;
        foreach (self::BRACKETS as [$upper, $rate]) {
            if ($pkp <= $lower) {
                break;
            }
            $tax += (min($pkp, $upper) - $lower) * $rate;
            $lower = $upper;
        }

        return (int) round($tax);
    }

    /** Pajak setahun dari bruto, iuran, PTKP. */
    public function annualTax(int $annualGross, int $pensionContribution, string $ptkpStatus, int $months, bool $hasNpwp): array
    {
        $biayaJabatan = (int) min(round($annualGross * 0.05), 500_000 * max(1, $months));
        $neto = max(0, $annualGross - $biayaJabatan - $pensionContribution);
        $ptkp = $this->ptkp($ptkpStatus);
        $pkp = (int) (floor(max(0, $neto - $ptkp) / 1000) * 1000);
        $tax = $this->progressiveTax($pkp);
        if (! $hasNpwp) {
            $tax = (int) round($tax * 1.2); // Pasal 21 ayat (5a): tanpa NPWP +20%
        }

        return ['gross' => $annualGross, 'biaya_jabatan' => $biayaJabatan, 'pension' => $pensionContribution, 'neto' => $neto,
            'ptkp' => $ptkp, 'pkp' => $pkp, 'tax' => $tax];
    }

    /**
     * Rekonsiliasi masa pajak terakhir.
     *
     * @param array{ptkp_status:string,has_npwp:bool,months:int,gross_ytd:int,gross_dec:int,pension_ytd:int,pension_dec:int,withheld_ytd:int,gross_up?:bool} $in
     *   gross_ytd/pension_ytd/withheld_ytd = akumulasi masa sebelum Desember; *_dec = masa Desember.
     *   gross_up=true: PPh21 ditanggung perusahaan sebagai tunjangan (tunjangan itu sendiri penghasilan) → dicari titik tetapnya.
     * @return array<string,int|float|bool>
     */
    public function reconcile(array $in): array
    {
        $grossUp = (bool) ($in['gross_up'] ?? false);
        $pension = $in['pension_ytd'] + $in['pension_dec'];
        $base = $in['gross_ytd'] + $in['gross_dec'];

        $decTax = 0;
        $calc = null;
        for ($i = 0; $i < 25; $i++) {
            $calc = $this->annualTax($base + ($grossUp ? $decTax : 0), $pension, $in['ptkp_status'], $in['months'], $in['has_npwp']);
            $next = $calc['tax'] - $in['withheld_ytd'];
            if ($next === $decTax || ! $grossUp) {
                $decTax = $next;
                break;
            }
            $decTax = max(0, $next);
        }
        if (! $grossUp || ($decTax === 0 && $calc['tax'] - $in['withheld_ytd'] < 0)) {
            $decTax = $calc['tax'] - $in['withheld_ytd']; // kelebihan potong tetap dilaporkan negatif
        }

        return $calc + ['withheld_ytd' => $in['withheld_ytd'], 'december_tax' => $decTax,
            'overpaid' => $decTax < 0 ? -$decTax : 0];
    }
}
