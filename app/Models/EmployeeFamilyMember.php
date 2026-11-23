<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeFamilyMember extends Model
{
    protected $fillable = [
        'employee_id', 'relation', 'sequence', 'name', 'birth_place', 'birth_date', 'gender', 'education', 'occupation',
    ];

    protected $casts = ['birth_date' => 'date'];

    // spouse & child = tanggungan (reimbursement, PPh21); father/mother/sibling = latar belakang
    // keluarga dari form lamaran (tidak dihitung tanggungan, tidak dibatasi jumlahnya).
    public static array $relationLabels = [
        'spouse'  => 'Istri / Suami',
        'child'   => 'Anak',
        'father'  => 'Ayah',
        'mother'  => 'Ibu',
        'sibling' => 'Saudara Kandung (termasuk diri sendiri)',
    ];

    /** Batas maksimal jumlah anggota keluarga per jenis hubungan, per karyawan. */
    public static array $maxCounts = [
        'spouse' => 1,
        'child'  => 3,
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
