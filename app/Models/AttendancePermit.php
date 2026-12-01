<?php

namespace App\Models;

use App\Contracts\Approvable;
use App\Services\AttendanceScanRecorder;
use App\Traits\AsApprovableRequest;
use App\Traits\HasApprovalWorkflow;
use App\Traits\HasHashid;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class AttendancePermit extends Model implements Approvable
{
    use AsApprovableRequest, LogsActivity, HasApprovalWorkflow, HasHashid;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'type', 'permit_time', 'notes'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('attendance_permit');
    }

    protected $fillable = [
        'employee_id', 'company_id', 'requested_by_user_id',
        'type', 'date', 'permit_time', 'reason', 'status', 'notes',
    ];

    protected $casts = ['date' => 'date'];

    public const DATANG = 'datang_siang';
    public const PULANG = 'pulang_cepat';

    public static array $typeLabels = [
        self::DATANG => 'Izin Datang Siang',
        self::PULANG => 'Izin Pulang Cepat',
    ];

    public static array $statusLabels = [
        'draft'     => 'Draft',
        'pending'   => 'Menunggu Persetujuan',
        'approved'  => 'Disetujui',
        'rejected'  => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];

    public static array $statusBadges = [
        'draft'     => 'secondary',
        'pending'   => 'warning',
        'approved'  => 'success',
        'rejected'  => 'danger',
        'cancelled' => 'secondary',
    ];

    public function isDraft(): bool { return $this->status === 'draft'; }

    public function timeLabel(): string { return substr((string) $this->permit_time, 0, 5); }

    public function typeLabel(): string { return self::$typeLabels[$this->type] ?? $this->type; }

    public function approvalTransactionType(): string
    {
        return 'attendance_permit';
    }

    public function approvalSummary(): string
    {
        return $this->typeLabel() . ' — ' . ($this->employee?->name ?? '?') . ' · ' . $this->date?->format('d/m/Y')
            . ' · jam ' . $this->timeLabel();
    }

    /** Saat disetujui: kalau karyawan sudah scan hari itu, hitung ulang terlambat / pulang cepatnya. */
    public function onApprovalApproved(): void
    {
        $this->forceFill(['status' => 'approved'])->save();

        AttendanceScanRecorder::refreshDay($this->employee_id, $this->date->toDateString());
    }
}
