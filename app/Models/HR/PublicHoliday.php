<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PublicHoliday extends Model
{
    protected $fillable = ['date', 'name', 'type'];
    protected $casts = ['date' => 'date'];

    /** Daftar tanggal libur (Y-m-d) dalam rentang — dipakai payroll, cuti, dan lembur. @return array<string,string> tanggal => nama */
    public static function between(\DateTimeInterface $from, \DateTimeInterface $to): array
    {
        return static::whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->get()->mapWithKeys(fn ($h) => [$h->date->format('Y-m-d') => $h->name])->all();
    }
}
