<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PolicyDocument extends Model
{
    protected $fillable = ['company_id', 'title', 'category', 'description', 'version', 'file_path', 'original_name', 'is_active', 'created_by_user_id'];
    protected $casts = ['is_active' => 'boolean'];

    public static array $categories = ['sop' => 'SOP', 'peraturan' => 'Peraturan Perusahaan', 'formulir' => 'Formulir', 'lainnya' => 'Lainnya'];

    public function acks(): HasMany { return $this->hasMany(PolicyAck::class); }
    public function company() { return $this->belongsTo(Company::class); }

    public function scopeVisibleTo($q, User $user)
    {
        $cid = $user->employee?->company_id;

        return $q->where('is_active', true)->when($cid, fn ($w) => $w->where(fn ($x) => $x->whereNull('company_id')->orWhere('company_id', $cid)));
    }

    public static function ready(): bool
    {
        static $ok = null;

        return $ok ??= \Illuminate\Support\Facades\Schema::hasTable('policy_documents');
    }
}
