<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Employee;
use App\Models\RoleCompanyAssignment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;

/**
 * Impor massal user dari Excel.
 *
 *   php artisan db:seed --class=UserExcelSeeder
 *   (file lain: UserExcelSeeder dengan env USER_EXCEL=/path/file.xlsx)
 *
 * File default: database/seeders/data/users.xlsx, sheet pertama, baris 1 = header:
 *   nama | email | role | company | nip | password
 *  - role     : satu atau lebih nama role, pisah koma (mis. "karyawan,hr_admin"). Kosong = karyawan.
 *  - company  : kode PT (proenergi/tds/pfr), pisah koma; kosong = semua company.
 *  - nip      : opsional, menautkan user ke data karyawan (employees.nip).
 *  - password : opsional; kosong = USER_DEFAULT_PASSWORD di .env, atau "ProPeople@2027".
 * Format alternatif (mis. "Nama Karyawan_Medical.xls"): semua sheet dibaca; judul sheet dipakai sebagai company
 * (PE=proenergi, TDS=tds, PFR=pfr) bila kolom company kosong; kolom "Name"+"Email" saja cukup (role = karyawan).
 * Baris tanpa email ("-") dilewati. Karyawan ditautkan lewat NIP, atau nama (hanya bila cocok persis 1 karyawan).
 * Simulasi tanpa menyimpan: USER_DRY_RUN=1.
 * Idempoten: email sama = diperbarui (nama, password, dan role user lama TIDAK diubah kecuali kolom role/password diisi).
 */
class UserExcelSeeder extends Seeder
{
    public function run(): void
    {
        $path = env('USER_EXCEL', database_path('seeders/data/users.xlsx'));
        if (! is_file($path)) {
            $this->command?->error("File tidak ditemukan: {$path}");
            return;
        }

        $dry = (bool) env('USER_DRY_RUN', false);
        $sheetAlias = ['pe' => 'proenergi', 'tds' => 'tds', 'pfr' => 'pfr'];
        $all = Excel::toArray(new \stdClass, $path);
        $sheetNames = array_map(fn ($s) => strtolower($s->getTitle()), \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getAllSheets());
        $defaultPw = env('USER_DEFAULT_PASSWORD', 'ProPeople@2027');
        $roles = Role::pluck('id', 'name');
        $companies = Company::pluck('id', 'code');

        $created = $updated = $skipped = 0;
        $errors = [];

        foreach ($all as $si => $rows) {
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($rows) ?? []);
        $header = array_map(fn ($h) => str_contains($h, 'email') ? 'email' : $h, $header);
        $sheetCompany = $sheetAlias[$sheetNames[$si] ?? ''] ?? null;
        foreach ($rows as $i => $r) {
            $line = $i + 2;
            $d = @array_combine($header, array_pad(array_slice($r, 0, count($header)), count($header), null));
            if (! $d) { continue; }
            if (! filter_var(trim((string) ($d['email'] ?? '')), FILTER_VALIDATE_EMAIL)) {
                if (trim((string) ($d['nama'] ?? $d['name'] ?? '')) !== '') { $errors[] = "[{$sheetNames[$si]}] baris {$line}: tanpa email valid, dilewati (" . trim((string) ($d['nama'] ?? $d['name'])) . ")"; $skipped++; }
                continue;
            }

            $email = strtolower(trim($d['email']));
            $name = trim((string) ($d['nama'] ?? $d['name'] ?? ''));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') {
                $errors[] = "Baris {$line}: nama/email tidak valid ({$email})"; $skipped++; continue;
            }

            $roleNames = array_filter(array_map('trim', explode(',', (string) ($d['role'] ?? ''))));
            $explicitRole = (bool) $roleNames;
            $roleNames = $roleNames ?: ['karyawan'];
            $bad = array_diff($roleNames, $roles->keys()->all());
            if ($bad) {
                $errors[] = "Baris {$line}: role tidak dikenal (" . implode(',', $bad) . ")"; $skipped++; continue;
            }

            $companyIds = [null];
            $codes = array_filter(array_map(fn ($c) => strtolower(trim($c)), explode(',', (string) (($d['company'] ?? '') ?: $sheetCompany))));
            if ($codes) {
                $badC = array_diff($codes, $companies->keys()->map('strtolower')->all());
                if ($badC) {
                    $errors[] = "Baris {$line}: kode company tidak dikenal (" . implode(',', $badC) . ")"; $skipped++; continue;
                }
                $companyIds = array_map(fn ($c) => $companies[$c] ?? $companies->first(fn ($v, $k) => strtolower($k) === $c), $codes);
            }

            if ($dry) { $exists = User::where('email', $email)->exists(); $exists ? $updated++ : $created++; $this->linkEmployee($d, $name, $codes, $companies, null, $errors, $line); continue; }

            $user = User::firstOrNew(['email' => $email]);
            $isNew = ! $user->exists;
            if ($isNew) { $user->name = $name; }
            if ($isNew || filled($d['password'] ?? null)) {
                $user->password = Hash::make(filled($d['password'] ?? null) ? (string) $d['password'] : $defaultPw);
            }
            $user->save();

            // User yang sudah ada & kolom role kosong: role/akses TIDAK disentuh (aman untuk admin/HR existing).
            if ($isNew || $explicitRole) {
                $user->roleCompanyAssignments()->delete();
                foreach ($roleNames as $rn) {
                    foreach ($companyIds as $cid) {
                        RoleCompanyAssignment::firstOrCreate(['user_id' => $user->id, 'role_id' => $roles[$rn], 'company_id' => $cid]);
                    }
                }
                $user->syncRoles($roleNames);
            }

            $this->linkEmployee($d, $name, $codes, $companies, $user, $errors, $line);

            $isNew ? $created++ : $updated++;
        }
        }

        $this->command?->info(($dry ? '[SIMULASI, tidak disimpan] ' : '') . "Selesai: {$created} dibuat, {$updated} diperbarui, {$skipped} dilewati.");
        foreach ($errors as $e) { $this->command?->warn($e); }
    }

    /** Tautkan ke karyawan via NIP, atau nama bila cocok persis 1 karyawan. $user null = simulasi. */
    private function linkEmployee(array $d, string $name, array $codes, $companies, ?User $user, array &$errors, int $line): void
    {
        $q = Employee::query();
        if (filled($d['nip'] ?? null)) {
            $q->where('nip', trim((string) $d['nip']));
        } else {
            $q->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)]);
            $ids = array_filter(array_map(fn ($c) => $companies->first(fn ($v, $k) => strtolower($k) === $c), $codes));
            if ($ids) { $q->whereIn('company_id', $ids); }
        }
        $found = $q->get();
        if ($found->count() !== 1) {
            $errors[] = "Baris {$line}: {$name} " . ($found->isEmpty() ? 'belum ada di data karyawan' : 'cocok >1 karyawan') . ' (user tidak ditautkan)';
            return;
        }
        if ($user) { $found->first()->update(['user_id' => $user->id]); }
    }
}
