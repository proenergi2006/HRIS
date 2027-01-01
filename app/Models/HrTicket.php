<?php

namespace App\Models;

use App\Traits\HasHashid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tiket layanan HR: karyawan mengajukan pertanyaan/permintaan, HR menjawab dengan batas waktu (SLA). */
class HrTicket extends Model
{
    use HasHashid;

    protected $fillable = ['employee_id', 'user_id', 'category', 'subject', 'body', 'status', 'assigned_to_user_id', 'due_at', 'resolved_at'];

    protected $casts = ['due_at' => 'datetime', 'resolved_at' => 'datetime'];

    public static array $categories = [
        'data'    => 'Perubahan data pribadi',
        'absensi' => 'Koreksi absensi',
        'gaji'    => 'Slip gaji / pajak',
        'cuti'    => 'Cuti & izin',
        'bpjs'    => 'BPJS / asuransi / medical',
        'lainnya' => 'Lainnya',
    ];

    public static array $statuses = [
        'open'        => 'Baru',
        'in_progress' => 'Diproses',
        'resolved'    => 'Selesai',
        'closed'      => 'Ditutup',
    ];

    public static array $badges = ['open' => 'warning', 'in_progress' => 'info', 'resolved' => 'success', 'closed' => 'secondary'];

    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
    public function user(): BelongsTo     { return $this->belongsTo(User::class); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to_user_id'); }
    public function replies(): HasMany    { return $this->hasMany(HrTicketReply::class)->orderBy('id'); }

    public function isActive(): bool { return in_array($this->status, ['open', 'in_progress'], true); }

    public function isOverdue(): bool { return $this->isActive() && $this->due_at && $this->due_at->isPast(); }

    public function statusLabel(): string   { return __(self::$statuses[$this->status] ?? $this->status); }
    public function categoryLabel(): string { return __(self::$categories[$this->category] ?? $this->category); }
}
