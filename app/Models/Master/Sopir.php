<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Model;

/**
 * Master supir (sopir) transportir dari database SYOP lama (lintas database, read-only).
 */
class Sopir extends Model
{
    protected $connection = 'mysql_old';
    protected $table = 'pro_master_transportir_sopir';
    protected $primaryKey = 'id_master';
    public $timestamps = false;

    public function scopeActive($q)
    {
        return $q->where('is_active', 1);
    }
}
