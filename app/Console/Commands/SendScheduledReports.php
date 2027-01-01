<?php

namespace App\Console\Commands;

use App\Mail\ScheduledReportMail;
use App\Models\ScheduledReport;
use App\Services\ReportCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendScheduledReports extends Command
{
    protected $signature = 'hr:send-scheduled-reports {--force : Kirim semua laporan aktif sekarang}';

    protected $description = 'Kirim laporan terjadwal (Excel) lewat email ke penerima yang ditentukan HR';

    public function handle(ReportCatalog $catalog): int
    {
        $sent = 0;
        foreach (ScheduledReport::where('is_active', true)->get() as $r) {
            if (! $this->option('force') && ! $r->isDue()) {
                continue;
            }
            $sent += self::dispatchOne($r, $catalog) ? 1 : 0;
        }
        $this->info("Laporan terjadwal terkirim: {$sent}.");

        return self::SUCCESS;
    }

    /** Kirim satu laporan; catat status terakhir. Mengembalikan true bila terkirim. */
    public static function dispatchOne(ScheduledReport $r, ReportCatalog $catalog): bool
    {
        $to = $r->recipientList();
        if (! $to) {
            $r->update(['last_status' => 'Gagal: tidak ada email penerima yang valid']);

            return false;
        }
        try {
            $file = \Illuminate\Support\Str::slug($r->name) . '-' . now()->format('Ymd') . '.xlsx';
            Mail::to($to)->send(new ScheduledReportMail($r->name, $catalog->xlsx($r->report_key, $r->company_id), $file));
            $r->update(['last_sent_at' => now(), 'last_status' => 'Terkirim ke ' . count($to) . ' penerima']);

            return true;
        } catch (\Throwable $e) {
            $r->update(['last_status' => 'Gagal: ' . \Illuminate\Support\Str::limit($e->getMessage(), 120)]);

            return false;
        }
    }
}
