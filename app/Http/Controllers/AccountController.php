<?php

namespace App\Http\Controllers;

use App\Models\UserNotificationPref;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/** Keamanan akun (login terakhir, sesi aktif), preferensi notifikasi, dan unduh data pribadi. */
class AccountController extends Controller
{
    // ── Keamanan ────────────────────────────────────────────────────────
    public function security(Request $request)
    {
        $user = $request->user();
        $dbSessions = config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'));
        $sessions = collect();
        if ($dbSessions) {
            $sessions = DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->orderByDesc('last_activity')->get()
                ->map(fn ($s) => [
                    'current' => $s->id === $request->session()->getId(),
                    'ip' => $s->ip_address, 'device' => $this->device((string) $s->user_agent),
                    'at' => \Carbon\Carbon::createFromTimestamp($s->last_activity),
                ]);
        }

        return view('account.security', [
            'prev' => $user->prev_login_at ? ['at' => $user->prev_login_at, 'ip' => $user->prev_login_ip, 'device' => $this->device((string) $user->prev_login_agent)] : null,
            'last' => $user->last_login_at ? ['at' => $user->last_login_at, 'ip' => $user->last_login_ip, 'device' => $this->device((string) $user->last_login_agent)] : null,
            'dbSessions' => $dbSessions, 'sessions' => $sessions,
        ]);
    }

    public function logoutOthers(Request $request)
    {
        $request->validate(['password' => 'required|string']);
        $user = $request->user();
        if (! Hash::check($request->password, $user->password)) {
            return back()->withErrors(['password' => __('Password tidak sesuai.')]);
        }
        abort_unless(config('session.driver') === 'database', 422);

        $n = DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();

        return back()->with('success', __(':n sesi di perangkat lain telah dikeluarkan.', ['n' => $n]));
    }

    private function device(string $ua): string
    {
        if ($ua === '') {
            return '—';
        }
        $browsers = ['/Edg\\//' => 'Edge', '/OPR\\/|Opera/' => 'Opera', '/Chrome\\//' => 'Chrome', '/Firefox\\//' => 'Firefox', '/Safari\\//' => 'Safari'];
        $systems = ['/Windows/' => 'Windows', '/Android/' => 'Android', '/iPhone|iPad|iOS/' => 'iOS', '/Mac OS X|Macintosh/' => 'macOS', '/Linux/' => 'Linux'];
        $b = 'Browser';
        foreach ($browsers as $re => $name) {
            if (preg_match($re, $ua)) {
                $b = $name;
                break;
            }
        }
        $o = '';
        foreach ($systems as $re => $name) {
            if (preg_match($re, $ua)) {
                $o = $name;
                break;
            }
        }

        return trim($b . ($o ? ' · ' . $o : ''));
    }

    // ── Preferensi notifikasi ───────────────────────────────────────────
    public function prefs(Request $request)
    {
        $off = UserNotificationPref::ready() ? UserNotificationPref::where('user_id', $request->user()->id)->where('enabled', false)->pluck('category')->all() : [];

        return view('account.notifications', ['cats' => UserNotificationPref::CATEGORIES, 'off' => $off, 'ready' => UserNotificationPref::ready()]);
    }

    public function savePrefs(Request $request)
    {
        abort_unless(UserNotificationPref::ready(), 404);
        $on = (array) $request->input('cat', []);
        foreach (array_keys(UserNotificationPref::CATEGORIES) as $c) {
            UserNotificationPref::updateOrCreate(['user_id' => $request->user()->id, 'category' => $c], ['enabled' => in_array($c, $on, true)]);
        }
        UserNotificationPref::flush();

        return back()->with('success', __('Preferensi notifikasi disimpan.'));
    }

    // ── Unduh data saya ─────────────────────────────────────────────────
    public function dataPage(Request $request)
    {
        abort_unless($request->user()->employee, 403, __('Akun Anda belum terhubung ke data karyawan.'));

        return view('account.data');
    }

    public function dataDownload(Request $request)
    {
        $user = $request->user();
        $e = $user->employee;
        abort_unless($e, 403);
        $e->load(['position:id,name', 'department:id,name', 'company:id,name', 'manager:id,name']);

        $attr = fn ($m, array $keys) => collect($keys)->mapWithKeys(fn ($k) => [$k => $m->{$k} instanceof \DateTimeInterface ? $m->{$k}->format('Y-m-d') : $m->{$k}])->all();

        $data = [
            'diekspor_pada' => now()->toIso8601String(),
            'catatan' => 'Salinan data pribadi Anda di ProPeople. Simpan file ini dengan aman.',
            'akun' => ['nama' => $user->name, 'email' => $user->email, 'login_terakhir' => optional($user->last_login_at)->toIso8601String()],
            'profil' => $attr($e, ['name', 'nip', 'email', 'phone', 'office_phone', 'home_phone', 'gender', 'birth_place', 'birth_date', 'domicile_address', 'domicile_city', 'ktp_address', 'ktp_city',
                'ktp_number', 'npwp_number', 'emergency_contact_name', 'emergency_contact_relation', 'emergency_contact_phone', 'emergency_contact2_name', 'emergency_contact2_relation', 'emergency_contact2_phone']),
            'pekerjaan' => ['perusahaan' => $e->company?->name, 'departemen' => $e->department?->name, 'jabatan' => $e->position?->name, 'atasan' => $e->manager?->name,
                'status' => $e->employment_status, 'tanggal_masuk' => optional($e->start_date)->format('Y-m-d'), 'akhir_kontrak' => optional($e->contract_end_date)->format('Y-m-d')],
            'keahlian' => $e->skills()->pluck('name')->all(),
            'cuti' => \App\Models\HR\LeaveRequest::with('leaveType:id,name')->where('employee_id', $e->id)->orderByDesc('start_date')->get()
                ->map(fn ($l) => ['jenis' => $l->leaveType?->name, 'mulai' => $l->start_date->format('Y-m-d'), 'selesai' => $l->end_date->format('Y-m-d'), 'hari' => (float) $l->total_days, 'status' => $l->status, 'alasan' => $l->reason])->all(),
            'saldo_cuti' => \App\Models\HR\LeaveBalance::with('leaveType:id,name')->where('employee_id', $e->id)->get()
                ->map(fn ($b) => ['jenis' => $b->leaveType?->name, 'tahun' => $b->year, 'jatah' => (float) $b->allocated, 'terpakai' => (float) $b->used])->all(),
            'absensi_12_bulan' => \App\Models\HR\AttendanceRecord::where('employee_id', $e->id)->where('date', '>=', now()->subMonths(12)->toDateString())->orderBy('date')->get()
                ->map(fn ($a) => ['tanggal' => substr((string) $a->date, 0, 10), 'masuk' => $a->check_in, 'pulang' => $a->check_out, 'status' => $a->status, 'terlambat_menit' => $a->late_minutes])->all(),
            'slip_gaji' => \App\Models\HR\PayrollSlip::with('period:id,month,year,status')->where('employee_id', $e->id)->whereHas('period', fn ($q) => $q->where('status', 'closed'))->get()
                ->map(fn ($s) => ['periode' => $s->period?->period_label, 'bruto' => (float) $s->gross_salary, 'potongan' => (float) $s->total_deductions, 'bersih' => (float) $s->net_salary])->all(),
            'apresiasi_diterima' => \App\Models\HR\Kudos::where('to_employee_id', $e->id)->orderByDesc('id')->limit(200)->get(['category', 'message', 'created_at'])
                ->map(fn ($k) => ['kategori' => $k->category, 'pesan' => $k->message, 'tanggal' => $k->created_at->format('Y-m-d')])->all(),
            'dokumen' => \App\Models\EmployeeDocument::where('employee_id', $e->id)->get(['title', 'doc_type', 'expires_at'])
                ->map(fn ($d) => ['judul' => $d->title, 'jenis' => $d->doc_type, 'kedaluwarsa' => optional($d->expires_at)->format('Y-m-d')])->all(),
        ];

        \Illuminate\Support\Facades\Log::info('Unduh data pribadi', ['user_id' => $user->id]);
        $name = 'data-saya-' . now()->format('Ymd') . '.json';

        return response(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
