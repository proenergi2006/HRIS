<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\HR\AttendanceRecord;
use App\Models\HR\Kudos;

/** Lencana pencapaian ringan — dihitung langsung dari data yang ada, tanpa tabel tambahan. */
class Badges
{
    /** @return array<int,array{key:string,icon:string,label:string,desc:string}> */
    public function for(Employee $e): array
    {
        $out = [];

        try {
            $received = Kudos::where('to_employee_id', $e->id)->where('category', '!=', 'birthday')->count();
            $given = Kudos::where('from_employee_id', $e->id)->where('category', '!=', 'birthday')->count();
            if ($received + $given > 0) {
                $out[] = ['key' => 'first_kudos', 'icon' => '🌟', 'label' => 'Apresiasi Pertama', 'desc' => 'Pernah memberi atau menerima apresiasi'];
            }
            if ($given >= 10) {
                $out[] = ['key' => 'helper', 'icon' => '🤝', 'label' => 'Penolong', 'desc' => 'Sudah memberi 10 apresiasi atau lebih'];
            }
            if ($received >= 5) {
                $out[] = ['key' => 'loved', 'icon' => '💙', 'label' => 'Disukai Rekan', 'desc' => 'Menerima 5 apresiasi atau lebih'];
            }
        } catch (\Throwable) {
        }

        if ($e->start_date) {
            $yrs = (int) $e->start_date->diffInYears(now());
            foreach ([10, 5, 3, 1] as $m) {
                if ($yrs >= $m) {
                    $out[] = ['key' => 'tenure', 'icon' => '🏅', 'label' => $m . ' Tahun Bersama', 'desc' => 'Masa kerja ' . $m . ' tahun atau lebih'];
                    break;
                }
            }
        }

        try {
            // Sebulan penuh tepat waktu: bulan (dalam 12 bulan terakhir, bukan bulan berjalan) dengan ≥ 15 hari hadir, 0 terlambat, 0 alpha.
            $rows = AttendanceRecord::where('employee_id', $e->id)
                ->where('date', '>=', now()->subMonths(12)->startOfMonth()->toDateString())
                ->where('date', '<', now()->startOfMonth()->toDateString())->get(['date', 'status'])
                ->groupBy(fn ($r) => substr((string) $r->date, 0, 7));
            foreach ($rows as $list) {
                $present = $list->whereIn('status', ['hadir'])->count();
                if ($present >= 15 && $list->where('status', 'telat')->count() === 0 && $list->where('status', 'alpha')->count() === 0) {
                    $out[] = ['key' => 'punctual', 'icon' => '⏰', 'label' => 'Tepat Waktu Sebulan', 'desc' => 'Satu bulan penuh tanpa terlambat atau alpha'];
                    break;
                }
            }
        } catch (\Throwable) {
        }

        try {
            if (app(ProfileCompleteness::class)->for($e)['pct'] >= 100) {
                $out[] = ['key' => 'complete', 'icon' => '✅', 'label' => 'Profil Lengkap', 'desc' => 'Semua data profil sudah terisi'];
            }
        } catch (\Throwable) {
        }

        return $out;
    }
}
