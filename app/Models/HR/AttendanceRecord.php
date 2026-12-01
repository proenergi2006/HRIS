<?php

namespace App\Models\HR;

use App\Models\Company;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    protected $fillable = [
        'employee_id', 'company_id', 'date', 'check_in', 'check_out',
        'status', 'late_minutes', 'early_leave_minutes', 'overtime_minutes', 'source', 'notes', 'photo_url', 'check_out_photo_url', 'check_in_device_id', 'check_out_device_id',
        'shift_id', 'scheduled_start', 'scheduled_end',
    ];

    protected $casts = ['date' => 'date'];

    public static array $statusLabels = [
        'hadir'  => 'Hadir',
        'telat'  => 'Hadir (Terlambat)',
        'izin'   => 'Izin',
        'sakit'  => 'Sakit',
        'cuti'   => 'Cuti',
        'alpha'  => 'Alpha',
        'libur'  => 'Libur',
    ];

    public static array $statusBadges = [
        'hadir'  => 'success',
        'telat'  => 'warning',
        'izin'   => 'info',
        'sakit'  => 'info',
        'cuti'   => 'primary',
        'alpha'  => 'danger',
        'libur'  => 'secondary',
    ];

    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
    public function company(): BelongsTo  { return $this->belongsTo(Company::class); }
    public function shift(): BelongsTo    { return $this->belongsTo(Shift::class); }
    public function checkInDevice(): BelongsTo  { return $this->belongsTo(AttendanceDevice::class, 'check_in_device_id'); }
    public function checkOutDevice(): BelongsTo { return $this->belongsTo(AttendanceDevice::class, 'check_out_device_id'); }

    /** Hari yang sudah lewat tapi hanya punya salah satu scan (lupa scan masuk / pulang). */
    public function incompleteLabel(): ?string
    {
        if (! in_array($this->status, ['hadir', 'telat'], true) || ! $this->date || ! $this->date->lt(today())) {
            return null;
        }
        if ($this->check_in && ! $this->check_out) { return 'Tidak ada scan pulang'; }
        if (! $this->check_in && $this->check_out) { return 'Tidak ada scan masuk'; }
        return null;
    }

    public function getWorkingHours(): ?float
    {
        if (! $this->check_in || ! $this->check_out) return null;
        [$hi, $mi] = explode(':', $this->check_in);
        [$ho, $mo] = explode(':', $this->check_out);
        $diff = ($ho * 60 + $mo) - ($hi * 60 + $mi);
        return round($diff / 60, 1);
    }
}
