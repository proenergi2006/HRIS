<?php

namespace App\Services\Payroll;

/**
 * Upah lembur sesuai Kepmenakertrans No. KEP-102/MEN/VI/2004.
 *  - Upah sejam = 1/173 × upah sebulan (gaji pokok + tunjangan tetap).
 *  - Hari kerja biasa: jam ke-1 = 1,5×; jam ke-2 dst = 2×.
 *  - Hari istirahat mingguan / libur resmi: 5 hari kerja/minggu → jam 1–8 = 2×, jam ke-9 = 3×, jam ke-10+ = 4×;
 *    6 hari kerja/minggu → jam 1–7 = 2×, jam ke-8 = 3×, jam ke-9+ = 4×.
 *  - Batas lembur hari kerja: 4 jam/hari dan 18 jam/minggu (Pasal 78 UU Ketenagakerjaan / PP 35/2021 Pasal 26).
 * Catatan: Sabtu "hari pendek" pada pola 6 hari kerja belum dibedakan (diperlakukan hari kerja biasa).
 */
class OvertimeCalculator
{
    public const MAX_WEEKDAY_HOURS_PER_DAY = 4;
    public const MAX_HOURS_PER_WEEK = 18;

    /** Pengali upah sejam untuk lembur sepanjang $hours jam pada satu hari. */
    public function multipliedHours(float $hours, bool $restDay, int $workweekDays = 5): float
    {
        if ($hours <= 0) {
            return 0.0;
        }
        if (! $restDay) {
            return min($hours, 1) * 1.5 + max(0, $hours - 1) * 2;
        }
        $tier1 = $workweekDays >= 6 ? 7 : 8;   // jam yang dibayar 2×
        $tier2 = $tier1 + 1;                   // jam yang dibayar 3×

        return min($hours, $tier1) * 2
            + max(0, min($hours, $tier2) - $tier1) * 3
            + max(0, $hours - $tier2) * 4;
    }

    /**
     * @param array<int,array{date:string,minutes:int}> $days  lembur per tanggal
     * @param callable(string):bool $isRestDay  true bila tanggal itu libur mingguan/libur resmi
     * @return array{amount:int,hourly_wage:int,hours:float,weighted_hours:float,warnings:array<int,string>}
     */
    public function calculate(array $days, int $monthlyWage, callable $isRestDay, int $workweekDays = 5): array
    {
        $hourly = $monthlyWage / 173;
        $weighted = 0.0;
        $hours = 0.0;
        $warnings = [];
        $perWeek = [];

        foreach ($days as $d) {
            if ($d['minutes'] <= 0) {
                continue;
            }
            $h = $d['minutes'] / 60;
            $rest = $isRestDay($d['date']);
            $hours += $h;
            $weighted += $this->multipliedHours($h, $rest, $workweekDays);

            if (! $rest) {
                $wk = date('o-W', strtotime($d['date']));
                $perWeek[$wk] = ($perWeek[$wk] ?? 0) + $h;
                if ($h > self::MAX_WEEKDAY_HOURS_PER_DAY) {
                    $warnings[] = sprintf('%s: lembur %.1f jam melebihi batas %d jam/hari', $d['date'], $h, self::MAX_WEEKDAY_HOURS_PER_DAY);
                }
            }
        }
        foreach ($perWeek as $wk => $h) {
            if ($h > self::MAX_HOURS_PER_WEEK) {
                $warnings[] = sprintf('Minggu %s: lembur %.1f jam melebihi batas %d jam/minggu', $wk, $h, self::MAX_HOURS_PER_WEEK);
            }
        }

        return ['amount' => (int) round($weighted * $hourly), 'hourly_wage' => (int) round($hourly), 'hours' => round($hours, 2),
            'weighted_hours' => round($weighted, 2), 'warnings' => $warnings];
    }
}
