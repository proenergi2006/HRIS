<?php

namespace App\Services;

use App\Models\Employee;

/** Persentase kelengkapan data karyawan + daftar yang masih kosong (untuk meter di profil & dashboard). */
class ProfileCompleteness
{
    /** @return array{pct:int, done:int, total:int, missing:array<int,string>} */
    public function for(Employee $e): array
    {
        $checks = [
            'Foto profil'            => fn () => filled($e->photo),
            'Email'                  => fn () => filled($e->email),
            'Nomor HP'               => fn () => filled($e->phone),
            'Tanggal lahir'          => fn () => (bool) $e->birth_date,
            'Alamat domisili'        => fn () => filled($e->domicile_address),
            'Nomor KTP'              => fn () => filled($e->ktp_number),
            'NPWP'                   => fn () => filled($e->npwp_number),
            'Status pernikahan'      => fn () => (bool) $e->marital_status_id,
            'Kontak darurat'         => fn () => filled($e->emergency_contact_name) && filled($e->emergency_contact_phone),
            'Rekening bank'          => fn () => $e->bankAccounts()->exists(),
        ];

        $missing = [];
        foreach ($checks as $label => $fn) {
            try {
                $ok = (bool) $fn();
            } catch (\Throwable) {
                $ok = true; // jangan menghukum karena error skema
            }
            if (! $ok) {
                $missing[] = $label;
            }
        }
        $total = count($checks);
        $done = $total - count($missing);

        return ['pct' => (int) round($done / $total * 100), 'done' => $done, 'total' => $total, 'missing' => $missing];
    }
}
