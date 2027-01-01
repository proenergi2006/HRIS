<?php

namespace App\Console\Commands;

use App\Models\Announcement;
use App\Models\User;
use App\Notifications\GenericNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class PublishDueAnnouncements extends Command
{
    protected $signature = 'announcements:publish-due';

    protected $description = 'Kabari karyawan saat pengumuman terjadwal sudah waktunya terbit';

    public function handle(): int
    {
        $n = 0;
        Announcement::where('is_active', true)->whereNull('notified_at')->where('published_at', '<=', now())->get()
            ->each(function (Announcement $a) use (&$n) {
                $n += self::notify($a);
            });
        $this->info("Pengumuman diberitahukan: {$n}.");

        return self::SUCCESS;
    }

    /** Kirim notifikasi ke semua pengguna yang boleh melihat; tandai agar tidak terkirim ganda. Mengembalikan 1 bila dikirim. */
    public static function notify(Announcement $a): int
    {
        if ($a->notified_at || ! $a->is_active) {
            return 0;
        }
        $a->forceFill(['notified_at' => now()])->save();

        $users = User::query()
            ->when($a->company_id, fn ($q, $c) => $q->whereHas('employee', fn ($e) => $e->where('company_id', $c)))
            ->when($a->created_by_user_id, fn ($q, $id) => $q->where('id', '!=', $id))
            ->get();
        $url = route('announcements.show', $a);
        foreach ($users as $u) {
            $u->notify(new GenericNotification(__('Pengumuman baru'), Str::limit($a->title, 120), $url, 'gd-announcement', 'announce'));
        }

        return 1;
    }
}
