<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reaction extends Model
{
    protected $fillable = ['user_id', 'target_type', 'target_id', 'emoji'];

    public const EMOJIS = ['👍', '🎉', '❤️', '👏'];
    public const TYPES = ['announcement', 'kudos'];

    /** Tabel ada? (supaya halaman tidak error sebelum migrasi dijalankan) */
    public static function ready(): bool
    {
        static $ok = null;

        return $ok ??= \Illuminate\Support\Facades\Schema::hasTable('reactions');
    }

    /** Hitung & status "saya" per emoji untuk daftar target. @return array<int,array<string,array{n:int,me:bool}>> */
    public static function summary(string $type, $ids, ?int $userId): array
    {
        $ids = collect($ids)->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }
        $out = [];
        foreach (static::where('target_type', $type)->whereIn('target_id', $ids)->get(['target_id', 'emoji', 'user_id']) as $r) {
            $row = &$out[$r->target_id][$r->emoji];
            $row = $row ?? ['n' => 0, 'me' => false];
            $row['n']++;
            if ($userId && (int) $r->user_id === $userId) {
                $row['me'] = true;
            }
            unset($row);
        }

        return $out;
    }
}
