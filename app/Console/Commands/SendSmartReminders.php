<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\HR\LeaveBalance;
use App\Models\User;
use App\Notifications\GenericNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/** Pengingat harian: kontrak/percobaan berakhir, dokumen kedaluwarsa, cuti bawaan hangus. Dedup per ember waktu (30/14/7 hari). */
class SendSmartReminders extends Command
{
    protected $signature = 'hr:smart-reminders {--dry : Hanya tampilkan, jangan kirim}';
    protected $description = 'Kirim notifikasi pengingat (kontrak, dokumen, saldo cuti) ke manajer, HR, dan karyawan';

    private int $sent = 0;

    public function handle(): int
    {
        $hr = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['hr_manager', 'hr_admin']))->get();

        // 1) Kontrak / masa percobaan berakhir ≤ 30 hari → atasan + HR
        Employee::where('is_active', true)->whereNotNull('contract_end_date')
            ->whereDate('contract_end_date', '>=', today())->whereDate('contract_end_date', '<=', today()->addDays(30))
            ->with('manager.user')->get()->each(function (Employee $e) use ($hr) {
                $days = (int) today()->diffInDays($e->contract_end_date);
                $bucket = $this->bucket($days);
                $label = $e->employment_status === 'probation' ? __('Masa percobaan') : __('Kontrak');
                $msg = __(':n (:label) berakhir :d — :days hari lagi.', ['n' => $e->name, 'label' => $label, 'd' => $e->contract_end_date->format('d/m/Y'), 'days' => $days]);
                $to = collect([$e->manager?->user])->merge($hr)->filter()->unique('id');
                $this->notifyOnce("contract:{$e->id}:{$e->contract_end_date->toDateString()}:{$bucket}", $to, __('Pengingat kontrak'), $msg, route('appraisal.employees.show', $e), 'gd-calendar');
            });

        // 2) Dokumen karyawan kedaluwarsa ≤ 30 hari → HR (+ pemilik)
        EmployeeDocument::with('employee.user')->whereNotNull('expires_at')
            ->whereDate('expires_at', '>=', today())->whereDate('expires_at', '<=', today()->addDays(30))->get()->each(function ($d) use ($hr) {
                if (! $d->employee || ! $d->employee->is_active) {
                    return;
                }
                $days = (int) today()->diffInDays($d->expires_at);
                $msg = __(':n: dokumen ":t" kedaluwarsa :d (:days hari lagi).', ['n' => $d->employee->name, 't' => $d->title, 'd' => $d->expires_at->format('d/m/Y'), 'days' => $days]);
                $to = collect([$d->employee->user])->merge($hr)->filter()->unique('id');
                $this->notifyOnce("doc:{$d->id}:{$d->expires_at->toDateString()}:{$this->bucket($days)}", $to, __('Dokumen akan kedaluwarsa'), $msg, route('appraisal.employees.show', $d->employee), 'gd-files');
            });

        // 2b) Sertifikasi kedaluwarsa ≤ 30 hari → pemilik + atasan + HR
        if (\Illuminate\Support\Facades\Schema::hasTable('employee_certifications')) {
            \App\Models\EmployeeCertification::with('employee.user', 'employee.manager.user')->whereNotNull('expires_at')
                ->whereDate('expires_at', '>=', today())->whereDate('expires_at', '<=', today()->addDays(30))->get()->each(function ($c) use ($hr) {
                    if (! $c->employee || ! $c->employee->is_active) {
                        return;
                    }
                    $days = (int) today()->diffInDays($c->expires_at);
                    $msg = __(':n: sertifikasi ":t" berakhir :d (:days hari lagi).', ['n' => $c->employee->name, 't' => $c->name, 'd' => $c->expires_at->format('d/m/Y'), 'days' => $days]);
                    $to = collect([$c->employee->user, $c->employee->manager?->user])->merge($hr)->filter()->unique('id');
                    $this->notifyOnce("cert:{$c->id}:{$c->expires_at->toDateString()}:{$this->bucket($days)}", $to, __('Sertifikasi akan berakhir'), $msg, route('certifications.mine'), 'gd-medall');
                });
        }

        // 3) Cuti bawaan hangus ≤ 14 hari → karyawan
        LeaveBalance::with('employee.user', 'leaveType')->where('carried_days', '>', 0)->whereNotNull('carried_expires_on')
            ->whereDate('carried_expires_on', '>=', today())->whereDate('carried_expires_on', '<=', today()->addDays(14))->get()->each(function ($b) {
                $u = $b->employee?->user;
                if (! $u || ! $b->employee->is_active || $b->getRemaining() <= 0) {
                    return;
                }
                $days = (int) today()->diffInDays($b->carried_expires_on);
                $msg = __('Cuti bawaan :n hari akan hangus pada :d. Gunakan sebelum itu.', ['n' => rtrim(rtrim((string) $b->carried_days, '0'), '.'), 'd' => $b->carried_expires_on->format('d/m/Y')]);
                $this->notifyOnce("carry:{$b->id}:{$b->carried_expires_on->toDateString()}:" . ($days <= 7 ? 7 : 14), collect([$u]), __('Cuti akan hangus'), $msg, route('leave.mine.create'), 'gd-calendar');
            });

        $this->info(($this->option('dry') ? '[dry] ' : '') . "Pengingat: {$this->sent} notifikasi.");

        return self::SUCCESS;
    }

    private function bucket(int $days): int
    {
        return $days <= 7 ? 7 : ($days <= 14 ? 14 : 30);
    }

    private function notifyOnce(string $key, $users, string $title, string $msg, string $url, string $icon): void
    {
        $key = 'smart-reminder:' . $key;
        if ($this->option('dry')) {
            $this->line(" - {$msg} → " . $users->pluck('name')->implode(', '));
            $this->sent += $users->count();

            return;
        }
        if (! Cache::add($key, 1, now()->addDays(45))) {
            return;
        }
        foreach ($users as $u) {
            $u->notify(new GenericNotification($title, $msg, $url, $icon, 'reminders'));
            $this->sent++;
        }
    }
}
