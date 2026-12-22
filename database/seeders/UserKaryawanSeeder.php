<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Employee;
use App\Models\RoleCompanyAssignment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Buat akun login karyawan (role "karyawan") dari daftar bawaan (sumber: Nama Karyawan_Medical.xls,
 * 22 Des 2026) — tanpa file Excel.
 *
 *   USER_DRY_RUN=1 php artisan db:seed --class=UserKaryawanSeeder   # simulasi, tidak menyimpan
 *   php artisan db:seed --class=UserKaryawanSeeder                  # eksekusi
 *
 * - Email yang SUDAH ada di tabel users dilewati total (nama, password, role tidak disentuh).
 * - Password awal: USER_DEFAULT_PASSWORD di .env, atau "ProPeople@2027".
 * - Ditautkan ke employees bila nama cocok persis dengan 1 karyawan di PT yang sama (belum tertaut).
 * - 11 orang PE tanpa email di sumber tidak dimasukkan: Albertus Handoko Seto, Mumun Wahyudi, Arjuna Edy,
 *   Puji Raharjo, Mukhamad Zeul Haq, Selamat Supriadi, Hendriyawan, Eko Budi Prastiyo, Ahmad Fadhil,
 *   Muhammad Nur Khoiri, Asrul Afandi.
 */
class UserKaryawanSeeder extends Seeder
{
    /** [kode PT, nama, email] */
    private const ROWS = [
        ['proenergi', 'FERA HESTITYN SIREGAR', 'fera.hestityn@proenergi.com'],
        ['proenergi', 'VICA KRISDIANATHA', 'vica@proenergi.com'],
        ['proenergi', 'AJI HARTAJI', 'aji@proenergi.com'],
        ['proenergi', 'BAGUS SETIAWAN', 'bagus.setiawan@proenergi.com'],
        ['proenergi', 'BAMBANG CAHYADI', 'bambang@proenergi.com'],
        ['proenergi', 'RENO OKTAVIAN WIBISONO', 'reno.oktavian@proenergi.com'],
        ['proenergi', 'DONNA DELAILA', 'donna@proenergi.com'],
        ['proenergi', 'FRANSISKA FEBBY PETRIANI', 'fransiska.febby@proenergi.com'],
        ['proenergi', 'NICKO PUTRA', 'niko@proenergi.com'],
        ['proenergi', 'DIAH NOERAINI,SE', 'diah@proenergi.com'],
        ['proenergi', 'RENI YULIANTY', 'reny.yulianty@proenergi.com'],
        ['proenergi', 'CHRISTIN KUSUMAWARDANI', 'christin@proenergi.com'],
        ['proenergi', 'RADIETA MARTINA PUTRI', 'radieta@proenergi.com'],
        ['proenergi', 'IRMAN', 'irman@proenergi.com'],
        ['proenergi', 'ACHMAD ANDRYAN', 'andryan@proenergi.com'],
        ['proenergi', 'ENNY PUJI ASTUTI', 'enny.puji@proenergi.com'],
        ['proenergi', 'RANIAH SUHAIMAH', 'raniah@proenergi.com'],
        ['proenergi', 'ERIKA YULYARI NOVA', 'erika@proenergi.com'],
        ['proenergi', 'CANDRA BAGUS SAPUTRA', 'candra.bagus@proenergi.com'],
        ['proenergi', 'SONY HARTONO', 'sony.hartono@proenergi.com'],
        ['proenergi', 'FITRI AYU NINGSIH', 'fitri.ayu@proenergi.com'],
        ['proenergi', 'DANA ARIANA', 'dana.ariana@proenergi.com'],
        ['proenergi', 'WIDHA AINI FAJRIAH', 'widha.aini@proenergi.com'],
        ['proenergi', 'ADE RESTIANI', 'ade.restiani@proenergi.com'],
        ['proenergi', 'MERRY NINGTIAS', 'merry.ningtias@proenergi.com'],
        ['proenergi', 'MUHAMMAD ILHAM JULISAR DWI WAHYU MUNAWAR', 'ilham.julisar@proenergi.com'],
        ['proenergi', 'MUHAMAD RAKA NUUR ALFAJRI', 'raka.alfajri@proenergi.com'],
        ['proenergi', 'MUHAMMAD EZAR MAFAZI', 'ezar.mafazi@proenergi.com'],
        ['proenergi', 'GEOGY ANGGARA', 'geogy.anggara@proenergi.com'],
        ['proenergi', 'MUHAMMAD RIDHO HUSAINI', 'ridho.husaini@proenergi.com'],
        ['proenergi', 'IWAN HERMAWAN', 'iwan.hermawan@proenergi.com'],
        ['proenergi', 'MUHAMMAD QINTHARA AHSAN', 'qinthara.ahsan@proenergi.com'],
        ['proenergi', 'FADLI FATHUR RAHMAN', 'fadli.fathur@proenergi.com'],
        ['proenergi', 'STEFANUS WIM KRISTANTO', 'stefanus.wim@proenergi.com'],
        ['proenergi', 'FREZA MAHAZTRA SANDI', 'freza.mahaztras@proenergi.com'],
        ['proenergi', 'AMALIA NURILMI', 'amalia.nurilmi@proenergi.com'],
        ['proenergi', 'IFAN SULAIMAN', 'ifan.sulaiman@proenergi.com'],
        ['proenergi', 'MUHAMMAD IRHAS', 'muhamamd.irhas@proenergi.com'],
        ['proenergi', 'MUGI PRAYOGO', 'mugi.prayogo@proenergi.com'],
        ['proenergi', 'RUSLIANTI PERMATA SARI', 'ruslianti.sari@proenergi.com'],
        ['proenergi', 'RENHOAR SAMUEL PITER ANDRE', 'samuel.andre@proenergi.com'],
        ['proenergi', 'SAPRILLAH', 'saprillah@proenergi.com'],
        ['proenergi', 'RENI INDRIYANI', 'reni.indriyani@proenergi.com'],
        ['proenergi', 'GARY FARREL SALSABILLA', 'gary.salsabilla@proenergi.com'],
        ['proenergi', 'RICKO WAHYU CHRISTANTO', 'ricko.wahyu@proenergi.com'],
        ['proenergi', 'WELLY', 'welly@proenergi.com'],
        ['proenergi', 'KHAIRANI ADILAH', 'khairani.adilah@proenergi.com'],
        ['proenergi', 'MUHAMMAD CHRISNALDI ABIMANYU', 'chrisnaldi.abimanyu@proenergi.com'],
        ['proenergi', 'RIZKY NUR ALFIAN', 'rizky.alfian@proenergi.com'],
        ['proenergi', 'SEPTYANA ANNISATUL M', 'septyana.annisa@proenergi.com'],
        ['proenergi', 'AYUDIA VITA SALMA', 'ayudia.salma@proenergi.com'],
        ['proenergi', 'SATRIO ADHI NUGROHO', 'satrio.nugroho@proenergi.com'],
        ['proenergi', 'LUKMAN PRAYOGA', 'lukman.prayoga@proenergi.com'],
        ['proenergi', 'DITA KHAIRUNNISA', 'dita.khairunnisa@proenergi.com'],
        ['proenergi', 'RAIH NALDI R.', 'raih.naldi@proenergi.com'],
        ['proenergi', 'LARASATI', 'larasati@proenergi.com'],
        ['proenergi', 'IRWANTI', 'irwanti@proenergi.com'],
        ['proenergi', 'DELAFASSYA CAHYA RAMADHANA', 'delafassya.ramadhana@proenergi.com'],
        ['proenergi', 'IRHAM', 'irham@proenergi.com'],
        ['proenergi', 'THUFAIL QOLBA AUFAR', 'thufail.qolba@proenergi.com'],
        ['proenergi', 'ALFATARI RAMADHAN', 'alfatari.ramadhan@proenergi.com'],
        ['proenergi', 'MUHAMMAD HADDAD RACHMATTULLAH', 'muhammad.haddad@proenergi.com'],
        ['proenergi', 'DESTIA AVIANI', 'destia.aviani@proenergi.com'],
        ['tds', 'RIZALDI FIRDAUS', 'rizaldi@tridayaselaras.co.id'],
        ['tds', 'ISNAENI ZUSHA', 'isnaeni.zusha@tridayaselaras.co.id'],
        ['tds', 'EKA RIYANTI', 'eka.riyanti@tridayaselaras.co.id'],
        ['tds', 'PAULUS ROBERT JUNIOR AMBARITA', 'paulus.robert@tridayaselaras.co.id'],
        ['tds', 'ANUGRAH PURBA', 'anugrah.purba@tridayaselaras.co.id'],
        ['tds', 'DEDY HERFANDA FAJAR YUDHATAMA', 'dedy.herfanda@tridayaselaras.co.id'],
        ['tds', 'MUHAMMAD JIEHAN LAMPUASA', 'jiehan.lampuasa@tridayaselaras.co.id'],
        ['tds', 'RASYID KANZA', 'rasyid.kanza@tridayaselaras.co.id'],
        ['tds', 'RINAL LUKITA', 'rinal.lukita@tridayaselaras.co.id'],
        ['pfr', 'DENNY TJANDRADJAJA', 'denny@pinnaforesta.co.id'],
        ['pfr', 'TEDY DJAJA', 'daniel@pinnaforesta.co.id'],
        ['pfr', 'SETIAWAN PRAHESTI', 'setiawan@pinnaforesta.co.id'],
        ['pfr', 'NOVANDRI AIN', 'novandri.ain@pinnaforesta.co.id'],
    ];

    public function run(): void
    {
        $dry = (bool) env('USER_DRY_RUN', false);
        $pw = env('USER_DEFAULT_PASSWORD', 'ProPeople@2027');
        $roleId = Role::where('name', 'karyawan')->value('id');
        if (! $roleId) { $this->command?->error('Role "karyawan" belum ada. Jalankan RoleSeeder dulu.'); return; }
        $companies = Company::pluck('id', 'code')->mapWithKeys(fn ($v, $k) => [strtolower($k) => $v]);

        $new = $skip = 0;
        $notes = [];
        foreach (self::ROWS as [$code, $name, $email]) {
            if (User::where('email', $email)->exists()) { $skip++; continue; }
            $cid = $companies[$code] ?? null;

            $emp = Employee::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
                ->when($cid, fn ($q) => $q->where('company_id', $cid))->get();
            if ($emp->count() !== 1) {
                $notes[] = "{$name} ({$code}): " . ($emp->isEmpty() ? 'belum ada di data karyawan' : 'nama cocok >1 karyawan') . ' — user dibuat tanpa tautan';
            }

            $new++;
            if ($dry) { continue; }

            $user = User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($pw)]);
            RoleCompanyAssignment::firstOrCreate(['user_id' => $user->id, 'role_id' => $roleId, 'company_id' => $cid]);
            $user->syncRoles(['karyawan']);
            if ($emp->count() === 1 && ! $emp->first()->user_id) { $emp->first()->update(['user_id' => $user->id]); }
        }

        $this->command?->info(($dry ? '[SIMULASI, tidak disimpan] ' : '') . "{$new} user baru, {$skip} sudah ada (dilewati).");
        foreach ($notes as $n) { $this->command?->warn($n); }
    }
}
