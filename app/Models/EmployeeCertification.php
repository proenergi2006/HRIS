<?php

namespace App\Models;

use App\Traits\HasHashid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Sertifikasi / lisensi karyawan (K3, profesi, MCU, dll.) dengan masa berlaku. */
class EmployeeCertification extends Model
{
    use HasHashid;

    protected $fillable = ['employee_id', 'category', 'name', 'issuer', 'credential_no', 'issued_at', 'expires_at', 'file_path', 'file_name', 'created_by_user_id'];

    protected $casts = ['issued_at' => 'date', 'expires_at' => 'date'];

    public static array $categories = [
        'k3'      => 'K3 / Keselamatan',
        'profesi' => 'Profesi',
        'teknis'  => 'Teknis',
        'mcu'     => 'MCU / Kesehatan',
        'bahasa'  => 'Bahasa',
        'lainnya' => 'Lainnya',
    ];

    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }

    public function categoryLabel(): string { return __(self::$categories[$this->category] ?? $this->category); }

    /** valid | expiring (≤ 60 hari) | expired | none (tanpa masa berlaku). */
    public function state(): string
    {
        if (! $this->expires_at) {
            return 'none';
        }
        if ($this->expires_at->isPast() && ! $this->expires_at->isToday()) {
            return 'expired';
        }

        return today()->diffInDays($this->expires_at) <= 60 ? 'expiring' : 'valid';
    }

    public function daysLeft(): ?int
    {
        return $this->expires_at ? (int) today()->diffInDays($this->expires_at, false) : null;
    }

    public function scopeAttention($q)
    {
        return $q->whereNotNull('expires_at')->whereDate('expires_at', '<=', today()->addDays(60));
    }
}
