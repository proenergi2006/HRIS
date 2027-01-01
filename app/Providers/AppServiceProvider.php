<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::useBootstrap();

        // Catat login terakhir (untuk "Login terakhir Anda" di Keamanan Akun).
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($e) {
            try {
                if (! \Illuminate\Support\Facades\Schema::hasColumn('users', 'last_login_at')) {
                    return;
                }
                $u = $e->user;
                $u->forceFill([
                    'prev_login_at' => $u->last_login_at, 'prev_login_ip' => $u->last_login_ip, 'prev_login_agent' => $u->last_login_agent,
                    'last_login_at' => now(), 'last_login_ip' => request()->ip(), 'last_login_agent' => mb_substr((string) request()->userAgent(), 0, 255),
                ])->saveQuietly();
            } catch (\Throwable) {
            }
        });

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
