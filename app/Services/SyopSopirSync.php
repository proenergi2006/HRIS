<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Master\EmployeeType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Kirim karyawan tipe MITRA (supir) dari ProPeople ke master supir SYOP (database lama, koneksi mysql_old).
 *  - Baru: INSERT ke pro_master_transportir_sopir, id_hris = id karyawan, id SYOP disimpan balik di employees.syop_sopir_id.
 *  - Sudah terhubung (syop_sopir_id terisi, mis. dipilih manual untuk data lama): UPDATE nama/status + id_hris.
 *  - Hanya karyawan tipe Mitra yang punya transportir. Tipe lain tidak pernah disentuh.
 * Gagal menghubungi SYOP tidak boleh menggagalkan penyimpanan karyawan — dicatat di log.
 */
class SyopSopirSync
{
    private const TABLE = 'pro_master_transportir_sopir';
    private const ACTOR = 'HRIS';

    public static function isMitra(Employee $e): bool
    {
        return $e->employee_type_id
            && EmployeeType::where('id', $e->employee_type_id)->where('code', 'MITRA')->exists();
    }

    /** Karyawan yang tipenya diubah dari Mitra ke tipe lain: supirnya di SYOP dinonaktifkan (tidak dihapus). */
    private static function deactivateIfLeftMitra(Employee $e): bool
    {
        if (! $e->wasChanged('employee_type_id') || $e->wasRecentlyCreated) {
            return false;
        }
        try {
            $n = DB::connection('mysql_old')->table(self::TABLE)->where('id_hris', $e->id)->where('is_active', 1)->update([
                'is_active'       => 0,
                'lastupdate_time' => now()->format('Y-m-d H:i:s'),
                'lastupdate_ip'   => mb_substr((string) (request()->ip() ?? '127.0.0.1'), 0, 20),
                'lastupdate_by'   => self::ACTOR,
            ]);
            return $n > 0;
        } catch (\Throwable $ex) {
            Log::error('Nonaktifkan supir SYOP gagal: ' . $ex->getMessage(), ['employee_id' => $e->id]);
            return false;
        }
    }

    /** Return true kalau ada data yang ditulis ke SYOP. */
    public static function push(Employee $e): bool
    {
        if (! self::isMitra($e)) {
            return self::deactivateIfLeftMitra($e);
        }
        if (! $e->syop_transportir_id) {
            return false;
        }

        try {
            $db     = DB::connection('mysql_old');
            $now    = now()->format('Y-m-d H:i:s');
            $ip     = (string) (request()->ip() ?? '127.0.0.1');
            $name   = mb_substr(trim($e->name), 0, 70);
            $active = $e->is_active ? 1 : 0;

            // Baris SYOP yang dituju: pilihan di form (menautkan data lama) atau baris yang sebelumnya
            // sudah dikirim dari karyawan ini (id_hris). Tanpa ini, mengganti transportir (dropdown supir
            // otomatis kosong) membuat perubahan tidak sampai ke SYOP.
            $linked = $db->table(self::TABLE)->where('id_hris', $e->id)->pluck('id_master')->all();
            $target = $e->syop_sopir_id ?: ($linked[0] ?? null);

            // Karyawan ini hanya boleh menaut ke satu baris supir.
            $stale = array_diff($linked, [$target]);
            if ($stale) {
                $db->table(self::TABLE)->whereIn('id_master', $stale)->update(['id_hris' => null]);
            }

            if ($target) {
                $db->table(self::TABLE)->where('id_master', $target)->update([
                    'id_transportir'  => $e->syop_transportir_id,
                    'nama_sopir'      => $name,
                    'is_active'       => $active,
                    'id_hris'         => $e->id,
                    'lastupdate_time' => $now,
                    'lastupdate_ip'   => mb_substr($ip, 0, 20),
                    'lastupdate_by'   => self::ACTOR,
                ]);
                $id = $target;
            } else {
                $id = $db->table(self::TABLE)->insertGetId([
                    'id_transportir' => $e->syop_transportir_id,
                    'nama_sopir'     => $name,
                    'is_active'      => $active,
                    'created_time'   => $now,
                    'created_ip'     => mb_substr($ip, 0, 20),
                    'created_by'     => self::ACTOR,
                    'id_hris'        => $e->id,
                ], 'id_master');
            }

            Employee::withoutEvents(fn () => Employee::whereKey($e->id)->update(['syop_sopir_id' => $id]));
            $e->syop_sopir_id = $id;
            return true;
        } catch (\Throwable $ex) {
            Log::error('Sinkron supir ke SYOP gagal: ' . $ex->getMessage(), ['employee_id' => $e->id]);
            return false;
        }
    }
}
