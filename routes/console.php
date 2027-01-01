<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('contract:remind')->dailyAt('08:00');
Schedule::command('approval:remind-overdue')->dailyAt('08:30');
Schedule::command('backup:database')->dailyAt('01:00');
Schedule::command('documents:remind')->dailyAt('08:15');
Schedule::command('leave:year-end')->yearlyOn(1, 1, '02:00');
Schedule::command('leave:expire-carry')->dailyAt('02:30');
Schedule::command('hr:remind-birthdays')->dailyAt('07:00');
Schedule::command('survey:auto-recur')->dailyAt('06:00');
Schedule::command('attendance:auto-fill')->dailyAt('03:00');
Schedule::command('hr:weekly-digest')->weeklyOn(1, '07:30')->when(fn () => (bool) config('sipro.digest.enabled'));

Schedule::command('announcements:publish-due')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('hr:daily-brief')->weekdays()->at('07:45')->withoutOverlapping();
Schedule::command('hr:send-scheduled-reports')->dailyAt('07:30')->withoutOverlapping();
Schedule::command('hr:smart-reminders')->dailyAt('07:00')->withoutOverlapping();
Schedule::command('hr:my-week')->weeklyOn(5, '16:00')->when(fn () => (bool) config('sipro.my_week.enabled', true));

// Denyut scheduler: dibaca halaman Status Sistem untuk mendeteksi cron yang mati.
Schedule::call(fn () => \Illuminate\Support\Facades\Cache::forever('sys:heartbeat', now()->toIso8601String()))->everyMinute()->name('sys-heartbeat');
