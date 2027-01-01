<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\HR\AttendanceRecord;
use App\Models\HR\Kudos;
use App\Models\HR\LeaveRequest;
use App\Notifications\GenericNotification;
use Illuminate\Console\Command;

/** Jumat sore: notifikasi ringkasan pribadi "Minggu saya" ke tiap karyawan (di bel notifikasi). */
class SendMyWeek extends Command
{
    protected $signature = 'hr:my-week {--dry : Hanya tampilkan, jangan kirim}';
    protected $description = 'Kirim ringkasan mingguan pribadi ke karyawan aktif yang punya akun';

    public function handle(): int
    {
        $from = now()->startOfWeek();
        $to = now()->endOfDay();
        $n = 0;

        Employee::where('is_active', true)->whereNotNull('user_id')->with('user')->chunkById(100, function ($chunk) use ($from, $to, &$n) {
            foreach ($chunk as $e) {
                if (! $e->user) {
                    continue;
                }
                $att = AttendanceRecord::where('employee_id', $e->id)->whereBetween('date', [$from->toDateString(), $to->toDateString()])->get();
                $present = $att->whereIn('status', ['hadir', 'telat'])->count();
                $late = $att->where('status', 'telat')->count();
                $leave = (float) LeaveRequest::where('employee_id', $e->id)->whereIn('status', ['approved', 'approved_hr'])
                    ->whereDate('start_date', '<=', $to)->whereDate('end_date', '>=', $from)->sum('total_days');
                $kudos = Kudos::where('to_employee_id', $e->id)->where('category', '!=', 'birthday')->where('created_at', '>=', $from)->count();

                $parts = [];
                if ($att->isNotEmpty()) {
                    $parts[] = __('hadir :n hari', ['n' => $present]) . ($late ? ' (' . __(':n kali terlambat', ['n' => $late]) . ')' : '');
                }
                if ($leave > 0) {
                    $parts[] = __('cuti/izin :n hari', ['n' => rtrim(rtrim(number_format($leave, 1, '.', ''), '0'), '.')]);
                }
                if ($kudos > 0) {
                    $parts[] = __(':n apresiasi diterima', ['n' => $kudos]);
                }
                if (! $parts) {
                    continue;
                }
                $msg = __('Minggu ini: :p. Selamat berakhir pekan!', ['p' => implode(', ', $parts)]);
                if ($this->option('dry')) {
                    $this->line(" - {$e->name}: {$msg}");
                } else {
                    $e->user->notify(new GenericNotification(__('Minggu saya'), $msg, route('dashboard'), 'gd-calendar', 'myweek'));
                }
                $n++;
            }
        });

        $this->info(($this->option('dry') ? '[dry] ' : '') . "Ringkasan: {$n} karyawan.");

        return self::SUCCESS;
    }
}
