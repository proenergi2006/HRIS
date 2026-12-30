<?php

namespace App\Services\Payroll;

/**
 * Pesangon, UPMK, UPH sesuai PP No. 35 Tahun 2021 (Pasal 40, 36–59) dan kompensasi PKWT (Pasal 15–17).
 * ‼️ Pengali per alasan PHK merangkum ketentuan PP 35/2021; tetap WAJIB divalidasi bagian legal sebelum dibayarkan,
 *    terutama bila ada PKB/PP yang memberi manfaat lebih besar (yang lebih menguntungkan karyawan yang berlaku).
 */
class SeveranceCalculator
{
    /** kode => [label, pengali pesangon, pengali UPMK, dapat UPH?, uang pisah saja?] */
    public const REASONS = [
        'efficiency_loss'     => ['Efisiensi karena perusahaan mengalami kerugian',             0.5,  1, true,  false],
        'efficiency_prevent'  => ['Efisiensi untuk mencegah kerugian',                           1,    1, true,  false],
        'close_loss'          => ['Perusahaan tutup karena kerugian terus-menerus 2 tahun',      0.5,  1, true,  false],
        'close_other'         => ['Perusahaan tutup bukan karena rugi',                          1,    1, true,  false],
        'force_majeure_close' => ['Keadaan memaksa (force majeure) — perusahaan tutup',          0.5,  1, true,  false],
        'force_majeure_keep'  => ['Keadaan memaksa (force majeure) — perusahaan tidak tutup',   0.75, 1, true,  false],
        'bankrupt'            => ['Perusahaan pailit',                                           1,    1, true,  false],
        'merger_refuse'       => ['Perubahan status/penggabungan — karyawan tidak bersedia',     0.5,  1, true,  false],
        'merger_company_refuse' => ['Perubahan status/penggabungan — perusahaan tidak bersedia', 1,    1, true,  false],
        'violation'           => ['Pelanggaran PK/PP/PKB (telah SP 3)',                          0.5,  1, true,  false],
        'sick_disabled'       => ['Sakit berkepanjangan / cacat akibat kecelakaan kerja (>12 bln)', 2,  1, true,  false],
        'retirement'          => ['Pensiun',                                                     1.75, 1, true,  false],
        'death'               => ['Meninggal dunia',                                             2,    1, true,  false],
        'resign'              => ['Mengundurkan diri atas kemauan sendiri',                      0,    0, true,  true],
        'absent'              => ['Mangkir ≥5 hari kerja (dianggap mengundurkan diri)',          0,    0, true,  true],
    ];

    /** Pasal 40 ayat (2): bulan upah pesangon menurut masa kerja (tahun penuh). */
    public function pesangonMonths(int $years): int
    {
        return min(9, $years + 1);
    }

    /** Pasal 40 ayat (3): bulan upah UPMK menurut masa kerja. */
    public function upmkMonths(int $years): int
    {
        return match (true) {
            $years >= 24 => 10, $years >= 21 => 8, $years >= 18 => 7, $years >= 15 => 6,
            $years >= 12 => 5,  $years >= 9 => 4,  $years >= 6 => 3,  $years >= 3 => 2,
            default => 0,
        };
    }

    /** Masa kerja dalam tahun & bulan penuh. @return array{years:int,months:int,total_months:int} */
    public function tenure(string $joinDate, string $endDate): array
    {
        $a = new \DateTimeImmutable($joinDate);
        $b = new \DateTimeImmutable($endDate);
        $diff = $a->diff($b->modify('+1 day'));
        $years = $diff->y;

        return ['years' => $years, 'months' => $diff->m, 'total_months' => $years * 12 + $diff->m];
    }

    /**
     * @param int $monthlyWage upah sebulan = upah pokok + tunjangan tetap
     * @return array<string,mixed>
     */
    public function calculate(string $reason, string $joinDate, string $endDate, int $monthlyWage, float $unusedLeaveDays = 0, int $otherUph = 0, int $leaveDivisor = 25): array
    {
        [$label, $pesMult, $upmkMult, $uphEligible, $pisahOnly] = self::REASONS[$reason] ?? self::REASONS['resign'];
        $t = $this->tenure($joinDate, $endDate);

        $pesMonths = $this->pesangonMonths($t['years']);
        $upmkMonths = $this->upmkMonths($t['years']);
        $pesangon = $pisahOnly ? 0 : (int) round($pesMonths * $pesMult * $monthlyWage);
        $upmk = $pisahOnly ? 0 : (int) round($upmkMonths * $upmkMult * $monthlyWage);
        $leavePay = $uphEligible ? (int) round(max(0, $unusedLeaveDays) * $monthlyWage / max(1, $leaveDivisor)) : 0;
        $uph = $uphEligible ? $leavePay + max(0, $otherUph) : 0;

        return [
            'reason_label' => $label, 'tenure' => $t, 'monthly_wage' => $monthlyWage,
            'pesangon_months' => $pesMonths, 'pesangon_multiplier' => $pesMult, 'pesangon' => $pesangon,
            'upmk_months' => $upmkMonths, 'upmk_multiplier' => $upmkMult, 'upmk' => $upmk,
            'leave_pay' => $leavePay, 'uph' => $uph, 'uang_pisah_note' => $pisahOnly,
            'total' => $pesangon + $upmk + $uph,
        ];
    }

    /**
     * Uang kompensasi akhir PKWT (PP 35/2021 Pasal 15–17): masa kerja (bulan, kumulatif dengan perpanjangan)/12 × 1 bulan upah.
     * Pasal 16: untuk masa kerja < 12 bulan dihitung proporsional; ≥ 12 bulan dihitung (bulan/12) × upah.
     */
    public function pkwtCompensation(int $totalMonths, int $monthlyWage): int
    {
        if ($totalMonths <= 0) {
            return 0;
        }

        return (int) round($totalMonths / 12 * $monthlyWage);
    }
}
