<?php

namespace App\Console\Commands;

use App\Mail\HrWeeklyDigestMail;
use App\Models\User;
use App\Services\HrWeeklyDigest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendHrWeeklyDigest extends Command
{
    protected $signature = 'hr:weekly-digest {--dry : Hanya tampilkan penerima & ringkasan, jangan kirim} {--to= : Kirim hanya ke satu alamat email (uji coba)}';
    protected $description = 'Kirim ringkasan SDM mingguan lewat email ke peran pimpinan (sipro.digest.roles)';

    public function handle(HrWeeklyDigest $builder): int
    {
        $digest = $builder->build();

        $users = $this->option('to')
            ? User::where('email', $this->option('to'))->get()
            : User::role(config('sipro.digest.roles', []))->whereNotNull('email')->get()
                ->filter(fn ($u) => \App\Models\UserNotificationPref::allows((int) $u->id, 'digest'))->values();
        $users = $users->unique('email')->values();

        $this->info('Periode: ' . $digest['period'] . ' | aktif ' . $digest['headcount'] . ' | masuk ' . $digest['joined']->count() . ' | keluar ' . $digest['left']->count());
        $this->info('Penerima (' . $users->count() . '): ' . $users->pluck('email')->implode(', '));

        if ($this->option('dry')) {
            $this->comment('--dry: tidak ada email dikirim.');

            return self::SUCCESS;
        }

        foreach ($users as $u) {
            try {
                Mail::to($u->email)->send(new HrWeeklyDigestMail($digest, $u->name));
            } catch (\Throwable $e) {
                $this->error("Gagal ke {$u->email}: " . $e->getMessage());
                report($e);
            }
        }

        return self::SUCCESS;
    }
}
