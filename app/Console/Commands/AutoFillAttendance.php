<?php

namespace App\Console\Commands;

use App\Services\AttendanceAutoFill;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class AutoFillAttendance extends Command
{
    protected $signature = 'attendance:auto-fill {--from= : Y-m-d (default 7 hari lalu)} {--to= : Y-m-d (default kemarin)} {--company= : ID PT} {--dry : hanya hitung}';
    protected $description = 'Isi absensi dari cuti yang disetujui dan buat alpha otomatis untuk hari kerja tanpa scan/izin';

    public function handle(AttendanceAutoFill $svc): int
    {
        $from = $this->option('from') ? Carbon::parse($this->option('from')) : now()->subDays(7);
        $to   = $this->option('to') ? Carbon::parse($this->option('to')) : now()->subDay();
        $co   = $this->option('company') ? (int) $this->option('company') : null;
        $dry  = (bool) $this->option('dry');

        $leave = $svc->syncApprovedLeaves($from, $to, $co, $dry);
        $alpha = $svc->fillAlpha($from, $to, $co, $dry);

        $this->info(sprintf('%s: cuti→absensi %d hari, alpha otomatis %d, dilewati (data mesin belum ada) %d.',
            $dry ? 'Simulasi' : 'Selesai', $leave, $alpha['created'], $alpha['skipped_no_data']));

        return self::SUCCESS;
    }
}
