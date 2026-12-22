<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Model;

/**
 * Master transportir dari database lama (lintas database, read-only).
 */
class Transportir extends Model
{
    protected $connection = 'mysql_old';
    protected $table = 'pro_master_transportir';
    protected $primaryKey = 'id_master';
    public $timestamps = false;

    public function scopeActive($q)
    {
        return $q->where('is_active', 1);
    }

    /** Hanya grup Pro Energi (semua cabang PE-*) dan TDS (PT. Tri Daya Selaras) — dipakai untuk dropdown supir mitra. */
    public function scopeGrupPro($q)
    {
        return $q->where(fn ($w) => $w->where('nama_suplier', 'like', 'Pro Energi%')
            ->orWhere('nama_suplier', 'like', '%Tri Daya Selaras%'));
    }

    public function getLabelAttribute(): string
    {
        $sup = trim((string) $this->nama_suplier);
        return $sup !== '' && strcasecmp($sup, $this->nama_transportir) !== 0
            ? "{$this->nama_transportir} ({$sup})"
            : (string) $this->nama_transportir;
    }
}
