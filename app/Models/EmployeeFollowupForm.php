<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Link form lanjutan (ber-token) untuk karyawan hasil konversi kandidat. */
class EmployeeFollowupForm extends Model
{
    public const VALID_DAYS = 14;

    protected $fillable = ['employee_id', 'token', 'expires_at', 'submitted_at', 'created_by_user_id'];

    protected $casts = ['expires_at' => 'datetime', 'submitted_at' => 'datetime'];

    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }

    public function isExpired(): bool   { return $this->expires_at->isPast(); }
    public function isSubmitted(): bool { return $this->submitted_at !== null; }
    public function url(): string       { return route('lengkapi.form', $this->token); }

    /** Buat link baru (token lama otomatis tidak berlaku) untuk karyawan ini. */
    public static function issueFor(Employee $employee, ?int $userId = null): self
    {
        return self::updateOrCreate(
            ['employee_id' => $employee->id],
            [
                'token'              => Str::random(48),
                'expires_at'         => now()->addDays(self::VALID_DAYS),
                'submitted_at'       => null,
                'created_by_user_id' => $userId,
            ]
        );
    }
}
