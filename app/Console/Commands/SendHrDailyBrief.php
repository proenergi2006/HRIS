<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\User;
use App\Notifications\GenericNotification;
use App\Services\HrWorkspace;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SendHrDailyBrief extends Command
{
    protected $signature = 'hr:daily-brief {--dry : Hanya tampilkan, jangan kirim}';

    protected $description = 'Ringkasan harian tim HR: apa yang menunggu tindakan hari ini';

    public function handle(HrWorkspace $ws): int
    {
        $skip = ['quality', 'payroll', 'onboarding', 'offboarding'];
        $born = Employee::where('is_active', true)->whereMonth('birth_date', today()->month)->whereDay('birth_date', today()->day)->count();
        $sent = 0;

        foreach (User::whereHas('roles', fn ($q) => $q->whereIn('name', ['hr_manager', 'hr_admin']))->get() as $u) {
            $parts = collect($ws->actionable($u))->reject(fn ($i) => in_array($i['key'], $skip, true))->map(fn ($i) => $i['label'] . ': ' . $i['count']);
            if ($born) {
                $parts->push(__(':n ulang tahun hari ini', ['n' => $born]));
            }
            if ($parts->isEmpty()) {
                continue;
            }
            $msg = $parts->implode(' · ');
            if ($this->option('dry')) {
                $this->line(" - {$u->name}: {$msg}");
                $sent++;
                continue;
            }
            if (! Cache::add('hr-brief:' . $u->id . ':' . today()->toDateString(), 1, now()->addDay())) {
                continue;
            }
            $u->notify(new GenericNotification(__('Ringkasan HR hari ini'), $msg, route('hr.workspace'), 'gd-bell', 'digest'));
            $sent++;
        }
        $this->info(($this->option('dry') ? '[dry] ' : '') . "Ringkasan terkirim: {$sent}.");

        return self::SUCCESS;
    }
}
