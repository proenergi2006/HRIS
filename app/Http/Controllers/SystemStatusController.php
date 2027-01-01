<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Halaman kesehatan sistem untuk admin: cron, email, migrasi, storage, job gagal, konfigurasi berisiko. */
class SystemStatusController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasRole('admin'), 403);

        $checks = [];
        $add = function (string $group, string $label, string $state, string $detail, ?string $hint = null) use (&$checks) {
            $checks[] = compact('group', 'label', 'state', 'detail', 'hint');
        };

        // Cron / scheduler — denyut dicatat tiap menit oleh schedule:run
        $beat = Cache::get('sys:heartbeat');
        $age = $beat ? now()->diffInMinutes(\Carbon\Carbon::parse($beat)) : null;
        if ($beat === null) {
            $add('Penjadwal', 'Cron schedule:run', 'fail', __('Belum pernah terdeteksi'), __('Aktifkan cron: * * * * * php artisan schedule:run (lihat DEPLOY-PRODUKSI.md §7). Tanpa ini email mingguan, pengingat, dan alpha otomatis tidak jalan.'));
        } elseif ($age > 5) {
            $add('Penjadwal', 'Cron schedule:run', 'fail', __('Terakhir :t (:m menit lalu)', ['t' => \Carbon\Carbon::parse($beat)->format('d/m H:i'), 'm' => $age]), __('Cron berhenti. Periksa crontab server.'));
        } else {
            $add('Penjadwal', 'Cron schedule:run', 'ok', __('Aktif — denyut :m menit lalu', ['m' => $age]));
        }

        // Database
        try {
            DB::select('select 1');
            $add('Basis data', 'Koneksi database', 'ok', DB::connection()->getDatabaseName());
        } catch (\Throwable $e) {
            $add('Basis data', 'Koneksi database', 'fail', $e->getMessage());
        }

        // Migrasi tertunda
        try {
            $files = collect(glob(database_path('migrations/*.php')))->map(fn ($f) => basename($f, '.php'));
            $ran = DB::table('migrations')->pluck('migration');
            $pending = $files->diff($ran)->values();
            $add('Basis data', 'Migrasi', $pending->isEmpty() ? 'ok' : 'fail', $pending->isEmpty() ? __('Semua migrasi sudah dijalankan') : __(':n migrasi tertunda', ['n' => $pending->count()]),
                $pending->isEmpty() ? null : __('Jalankan: php artisan migrate --force') . ' — ' . $pending->take(3)->implode(', '));
        } catch (\Throwable) {
            $add('Basis data', 'Migrasi', 'warn', __('Tidak bisa diperiksa'));
        }

        // Email
        $mailer = config('mail.default');
        $isReal = ! in_array($mailer, ['log', 'array'], true);
        $add('Email', 'Pengirim email', $isReal ? 'ok' : 'warn', $mailer . ($isReal ? ' · ' . (config("mail.mailers.$mailer.host") ?? '') : ''),
            $isReal ? null : __('Email hanya ditulis ke log. Isi MAIL_* di .env agar email mingguan dan reset password terkirim.'));
        $add('Email', 'Email ringkasan mingguan', config('sipro.digest.enabled') ? 'ok' : 'warn', config('sipro.digest.enabled') ? __('Aktif') : __('Mati (HR_DIGEST_ENABLED=false)'));

        // Antrean
        $q = config('queue.default');
        $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $add('Antrean', 'Job gagal', $failed ? 'warn' : 'ok', $failed ? __(':n job gagal', ['n' => $failed]) : __('Tidak ada'), $failed ? __('Lihat: php artisan queue:failed') : null);
        $add('Antrean', 'Driver antrean', 'ok', $q . ($q === 'sync' ? ' (' . __('diproses langsung') . ')' : ''));

        // Penyimpanan
        $writable = is_writable(storage_path('app')) && is_writable(storage_path('logs'));
        $add('Penyimpanan', 'Folder storage bisa ditulis', $writable ? 'ok' : 'fail', $writable ? 'OK' : __('Tidak bisa menulis'), $writable ? null : __('Perbaiki izin folder storage/.'));
        $free = @disk_free_space(storage_path());
        $used = $this->dirSize(storage_path('app'));
        $add('Penyimpanan', 'Ruang disk', $free !== false && $free < 1073741824 ? 'warn' : 'ok',
            __('Bebas :f · file aplikasi :u', ['f' => $free !== false ? $this->bytes($free) : '?', 'u' => $this->bytes($used)]));
        $logFile = storage_path('logs/laravel.log');
        $logSize = is_file($logFile) ? filesize($logFile) : 0;
        $add('Penyimpanan', 'Ukuran log', $logSize > 50 * 1048576 ? 'warn' : 'ok', $this->bytes($logSize), $logSize > 50 * 1048576 ? __('Log besar; pertimbangkan dirotasi/dibersihkan.') : null);

        // Konfigurasi berisiko
        $prod = app()->environment('production');
        $add('Konfigurasi', 'Lingkungan', 'ok', app()->environment());
        $add('Konfigurasi', 'APP_DEBUG', config('app.debug') && $prod ? 'fail' : (config('app.debug') ? 'warn' : 'ok'), config('app.debug') ? 'true' : 'false',
            config('app.debug') ? __('Matikan APP_DEBUG di produksi agar detail error tidak bocor.') : null);
        $https = str_starts_with((string) config('app.url'), 'https://');
        $add('Konfigurasi', 'HTTPS (APP_URL)', $https ? 'ok' : ($prod ? 'warn' : 'ok'), (string) config('app.url'), $https ? null : __('Gunakan HTTPS agar PWA dan cookie aman bekerja.'));
        $add('Konfigurasi', 'Cache', 'ok', config('cache.default') . ' · ' . __('sesi') . ' ' . config('session.driver'));

        $groups = collect($checks)->groupBy('group');
        $worst = collect($checks)->pluck('state')->contains('fail') ? 'fail' : (collect($checks)->pluck('state')->contains('warn') ? 'warn' : 'ok');

        return view('system.status', compact('groups', 'worst'));
    }

    private function bytes(int|float $b): string
    {
        foreach (['B', 'KB', 'MB', 'GB', 'TB'] as $i => $u) {
            if ($b < 1024 || $u === 'TB') {
                return ($i ? number_format($b, 1) : (string) (int) $b) . ' ' . $u;
            }
            $b /= 1024;
        }

        return '';
    }

    private function dirSize(string $dir): int
    {
        $size = 0;
        try {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $f) {
                $size += $f->getSize();
            }
        } catch (\Throwable) {
        }

        return $size;
    }
}
