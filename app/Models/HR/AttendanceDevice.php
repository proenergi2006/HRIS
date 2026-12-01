<?php

namespace App\Models\HR;

use App\Models\Branch;
use App\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceDevice extends Model
{
    protected $fillable = ['cloud_id', 'name', 'company_id', 'branch_id', 'timezone', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public static array $timezones = [
        'Asia/Jakarta'  => 'WIB',
        'Asia/Makassar' => 'WITA',
        'Asia/Jayapura' => 'WIT',
    ];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function branch(): BelongsTo  { return $this->belongsTo(Branch::class); }

    public function tzLabel(): string { return self::$timezones[$this->timezone] ?? $this->timezone; }
}
