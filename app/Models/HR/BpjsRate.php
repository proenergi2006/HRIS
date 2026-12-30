<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Model;

class BpjsRate extends Model
{
    protected $fillable = ['company_id', 'year', 'jht_employee', 'jht_company', 'jp_employee', 'jp_company', 'jp_wage_cap',
        'jkk_company', 'jkm_company', 'kes_employee', 'kes_company', 'kes_wage_cap', 'min_wage'];

    /** Tarif untuk PT & tahun: baris khusus PT dulu, lalu baris umum, lalu bawaan. */
    public static function forCompany(?int $companyId, int $year): self
    {
        return static::where('year', $year)->where('company_id', $companyId)->first()
            ?? static::where('year', $year)->whereNull('company_id')->first()
            ?? new static(['year' => $year, 'jht_employee' => 2, 'jht_company' => 3.7, 'jp_employee' => 1, 'jp_company' => 2,
                'jp_wage_cap' => 10547400, 'jkk_company' => 0.24, 'jkm_company' => 0.3, 'kes_employee' => 1, 'kes_company' => 4,
                'kes_wage_cap' => 12000000]);
    }
}
