<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduledReport extends Model
{
    protected $fillable = ['name', 'report_key', 'frequency', 'day', 'recipients', 'company_id', 'is_active', 'last_sent_at', 'last_status', 'created_by_user_id'];

    protected $casts = ['is_active' => 'boolean', 'last_sent_at' => 'datetime'];

    public static array $days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }

    public function recipientList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', (string) $this->recipients)), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
    }

    /** Jatuh tempo hari ini dan belum terkirim hari ini. */
    public function isDue(?\Carbon\Carbon $now = null): bool
    {
        $now ??= now();
        if (! $this->is_active || ($this->last_sent_at && $this->last_sent_at->isSameDay($now))) {
            return false;
        }

        return $this->frequency === 'monthly'
            ? $now->day === min((int) $this->day, 28)
            : $now->dayOfWeekIso === (int) $this->day;
    }
}
