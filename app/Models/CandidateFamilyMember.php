<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateFamilyMember extends Model
{
    protected $fillable = [
        'candidate_id', 'relation', 'sequence', 'name', 'birth_place', 'birth_date', 'gender', 'education', 'occupation',
    ];

    protected $casts = ['birth_date' => 'date'];

    /** Urutan baris & label sesuai format HR (Latar Belakang Keluarga, termasuk diri sendiri). */
    public static array $relationLabels = [
        'father'  => 'Ayah',
        'mother'  => 'Ibu',
        'sibling' => 'Anak Ke-',   // anak ke-N dalam keluarga asal (termasuk pelamar)
        'spouse'  => 'Pasangan',
        'child'   => 'Anak Ke-',   // anak pelamar sendiri
    ];

    public function candidate(): BelongsTo { return $this->belongsTo(Candidate::class); }

    /** Label tampilan, mis. "Ayah", "Anak Ke-2 (keluarga asal)", "Anak Ke-1 (anak sendiri)". */
    public function label(): string
    {
        return match ($this->relation) {
            'sibling' => 'Anak Ke-' . $this->sequence . ' (keluarga asal)',
            'child'   => 'Anak Ke-' . $this->sequence . ' (anak sendiri)',
            default   => self::$relationLabels[$this->relation] ?? $this->relation,
        };
    }
}
