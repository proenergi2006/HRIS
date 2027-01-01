<?php

namespace App\Services;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Pemeriksa kualitas data karyawan aktif: kolom kosong, duplikat, dan kontrak lewat tanggal.
 * Tiap temuan membawa daftar karyawan (maks 300 id) supaya bisa langsung diperbaiki.
 */
class DataQuality
{
    private const WEIGHT = ['high' => 3, 'med' => 2, 'low' => 1];

    /** Jumlah total temuan, di-cache singkat untuk badge Pusat Kerja. */
    public static function issueCount(?int $companyId = null): int
    {
        return Cache::remember('dq:count:' . ($companyId ?? 'all'), 300, fn () => collect((new self())->run($companyId)['checks'])->sum('count'));
    }

    /** @return array{score:int,total:int,checks:array<int,array>} */
    public function run(?int $companyId = null): array
    {
        $base = fn (): Builder => Employee::query()->where('is_active', true)->when($companyId, fn ($q, $c) => $q->where('company_id', $c));
        $total = $base()->count();

        $defs = [
            ['start_date',       'high', __('Tanggal mulai kerja kosong'),             $base()->whereNull('start_date')],
            ['ktp',              'high', __('No. KTP kosong'),                         $base()->whereNull('ktp_number')],
            ['bank',             'high', __('Belum punya rekening bank aktif'),         $base()->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('employee_bank_accounts')->whereColumn('employee_bank_accounts.employee_id', 'employees.id')->where('employee_bank_accounts.is_active', true))],
            ['salary',           'high', __('Belum punya struktur gaji'),              $base()->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('employee_salary_components')->whereColumn('employee_salary_components.employee_id', 'employees.id'))],
            ['contract_overdue', 'high', __('Kontrak/probation lewat tanggal tapi masih aktif'), $base()->whereNotNull('contract_end_date')->whereDate('contract_end_date', '<', today())->whereIn('employment_status', ['probation', 'contract'])],
            ['position',         'med',  __('Jabatan kosong'),                         $base()->whereNull('position_id')],
            ['department',       'med',  __('Departemen kosong'),                      $base()->whereNull('department_id')],
            ['manager',          'med',  __('Atasan langsung kosong'),                 $base()->whereNull('manager_id')],
            ['birth',            'med',  __('Tanggal lahir kosong'),                   $base()->whereNull('birth_date')],
            ['phone',            'med',  __('No. telepon kosong'),                     $base()->where(fn ($q) => $q->whereNull('phone')->orWhere('phone', ''))],
            ['email',            'med',  __('Email kosong'),                           $base()->where(fn ($q) => $q->whereNull('email')->orWhere('email', ''))],
            ['emergency',        'low',  __('Kontak darurat kosong'),                  $base()->where(fn ($q) => $q->whereNull('emergency_contact_phone')->orWhere('emergency_contact_phone', ''))],
            ['npwp',             'low',  __('NPWP kosong (opsional)'),                 $base()->whereNull('npwp_number')],
            ['no_user',          'low',  __('Belum punya akun login'),                 $base()->whereNull('user_id')],
        ];

        $checks = [];
        foreach ($defs as [$key, $sev, $label, $q]) {
            $ids = (clone $q)->limit(300)->pluck('employees.id')->all();
            $checks[] = ['key' => $key, 'severity' => $sev, 'label' => $label, 'count' => (clone $q)->count(), 'ids' => $ids];
        }

        // Duplikat pada kolom yang tidak dienkripsi.
        foreach ([['dup_email', 'email', __('Email ganda')], ['dup_nip', 'nip', __('NIP ganda')], ['dup_finger', 'finger_id', __('ID fingerprint ganda')]] as [$key, $col, $label]) {
            $dupValues = $base()->whereNotNull($col)->where($col, '!=', '')->select($col)->groupBy($col)->havingRaw('count(*) > 1')->pluck($col);
            $q = $base()->whereIn($col, $dupValues->all() ?: ['__none__']);
            $checks[] = ['key' => $key, 'severity' => 'high', 'label' => $label, 'count' => (clone $q)->count(), 'ids' => (clone $q)->limit(300)->pluck('employees.id')->all()];
        }

        $weightMax = array_sum(array_map(fn ($c) => self::WEIGHT[$c['severity']], $checks)) * max(1, $total);
        $weightBad = array_sum(array_map(fn ($c) => self::WEIGHT[$c['severity']] * min($c['count'], $total), $checks));
        $score = $total ? (int) round(100 * (1 - $weightBad / $weightMax)) : 100;

        return ['score' => $score, 'total' => $total, 'checks' => $checks];
    }
}
