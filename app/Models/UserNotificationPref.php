<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class UserNotificationPref extends Model
{
    protected $fillable = ['user_id', 'category', 'enabled'];
    protected $casts = ['enabled' => 'boolean'];

    /** kategori => [label, keterangan]. Notifikasi penting (persetujuan, slip gaji) sengaja tidak bisa dimatikan. */
    public const CATEGORIES = [
        'reminders' => ['Pengingat', 'Kontrak, dokumen kedaluwarsa, dan cuti yang akan hangus'],
        'myweek'    => ['Ringkasan "Minggu saya"', 'Rekap pribadi setiap Jumat sore'],
        'kudos'     => ['Apresiasi dari rekan', 'Saat seseorang mengirim kudos untuk Anda'],
        'wishes'    => ['Ucapan ulang tahun', 'Ucapan dari rekan kerja di hari ulang tahun Anda'],
        'digest'    => ['Email ringkasan mingguan HR', 'Hanya untuk penerima ringkasan mingguan'],
        'announce'  => ['Pengumuman baru', 'Saat pengumuman perusahaan terbit'],
    ];

    private static ?array $cache = null;

    public static function ready(): bool
    {
        static $ok = null;

        return $ok ??= Schema::hasTable('user_notification_prefs');
    }

    /** Default aktif; hanya kategori yang dimatikan eksplisit yang diblokir. */
    public static function allows(int $userId, ?string $category): bool
    {
        if (! $category || ! static::ready()) {
            return true;
        }
        $key = $userId;
        self::$cache[$key] ??= static::where('user_id', $userId)->where('enabled', false)->pluck('category')->all();

        return ! in_array($category, self::$cache[$key], true);
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
