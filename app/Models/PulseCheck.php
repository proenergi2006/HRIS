<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PulseCheck extends Model
{
    protected $fillable = ['user_id', 'company_id', 'week', 'score'];
    protected $casts = ['week' => 'date'];

    public const FACES = [1 => '😞', 2 => '😕', 3 => '😐', 4 => '🙂', 5 => '😄'];
    public const MIN_RESPONSES = 3; // di bawah ini rata-rata disembunyikan agar anonim

    public static function currentWeek(): string
    {
        return now()->startOfWeek()->toDateString();
    }

    public static function ready(): bool
    {
        static $ok = null;

        return $ok ??= \Illuminate\Support\Facades\Schema::hasTable('pulse_checks');
    }
}
