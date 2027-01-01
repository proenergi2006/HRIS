<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Employee;
use App\Models\HR\AttendanceRecord;
use App\Models\HR\LeaveBalance;
use App\Models\HR\PayrollSlip;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Data pemanis halaman depan: sapaan, pengumuman, ulang tahun & masa kerja, ringkasan pribadi.
 * Semua query ringan dan dibungkus agar kegagalan satu widget tidak merusak dashboard.
 */
class DashboardWidgets
{
    public const WINDOW_DAYS = 7;

    public function greetingKey(?Carbon $now = null): string
    {
        $h = ($now ?? now())->hour;

        return match (true) {
            $h < 11 => 'Selamat pagi',
            $h < 15 => 'Selamat siang',
            $h < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }

    public function build(User $user): array
    {
        $employee = $user->employee;

        return [
            'greeting'      => $this->greetingKey(),
            'firstName'     => $this->firstName($employee?->name ?: $user->name),
            'announcements' => $this->safe(fn () => $this->announcements($user), collect()),
            'celebrations'  => $this->safe(fn () => $this->celebrations($employee), ['birthdays' => collect(), 'anniversaries' => collect(), 'newcomers' => collect()]),
            'mine'          => $this->safe(fn () => $this->mine($employee), null),
            'outToday'      => $this->safe(fn () => $this->outToday($user, $employee), ['today' => collect(), 'back' => collect()]),
            'pulse'         => $this->safe(fn () => $this->pulse($user), null),
            'actions'       => $this->safe(fn () => $this->actions($user), []),
            'shortcuts'     => $this->safe(fn () => \App\Models\UserShortcut::where('user_id', $user->id)->orderBy('id')->get(['title', 'url']), collect()),
            'moment'        => $this->safe(fn () => $this->moment($employee), ['birthday' => false, 'anniversary' => null, 'welcome' => false, 'milestone' => null, 'season' => null, 'keys' => []]),
        ];
    }

    private function firstName(string $name): string
    {
        $name = trim(preg_replace('/\s+/', ' ', $name));

        return $name === '' ? '' : (explode(' ', $name)[0]);
    }

    private function safe(callable $fn, $fallback)
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            report($e);

            return $fallback;
        }
    }

    public function announcements(User $user): Collection
    {
        return Announcement::published()->visibleTo($user)
            ->orderByDesc('is_pinned')->orderByDesc('published_at')->orderByDesc('id')
            ->limit(3)->get();
    }

    /** Ulang tahun & hari jadi dalam WINDOW_DAYS ke depan, plus karyawan baru 30 hari terakhir. */
    public function celebrations(?Employee $viewer): array
    {
        $today = now()->startOfDay();
        $base  = Employee::query()->where('is_active', true)
            ->when($viewer?->company_id, fn ($q, $c) => $q->where('company_id', $c));

        $within = function (?Carbon $date) use ($today): ?int {
            if (! $date) {
                return null;
            }
            // Hari berikutnya ulang tahun/jadi (tahun ini atau tahun depan).
            $next = $date->copy()->year($today->year)->startOfDay();
            if ($date->month === 2 && $date->day === 29 && ! $today->isLeapYear()) {
                $next = Carbon::create($today->year, 2, 28)->startOfDay();
            }
            if ($next->lt($today)) {
                $next = $next->addYear();
            }
            $diff = (int) $today->diffInDays($next);

            return $diff <= self::WINDOW_DAYS ? $diff : null;
        };

        $birthdays = (clone $base)->whereNotNull('birth_date')->get(['id', 'name', 'photo', 'birth_date'])
            ->map(fn ($e) => ['name' => $e->name, 'avatar' => $e->avatarUrl(), 'id' => $e->id, 'in' => $within($e->birth_date), 'date' => $e->birth_date])
            ->filter(fn ($r) => $r['in'] !== null)->sortBy('in')->values();

        $wished = $viewer
            ? \App\Models\HR\Kudos::where('from_employee_id', $viewer->id)->where('category', 'birthday')->whereYear('created_at', now()->year)->pluck('to_employee_id')->all()
            : [];
        $birthdays = $birthdays->map(function ($r) use ($wished, $viewer) {
            $r['can_wish'] = $viewer && $r['id'] !== $viewer->id && $r['in'] <= 3;
            $r['wished']   = in_array($r['id'], $wished, true);

            return $r;
        });

        $anniversaries = (clone $base)->whereNotNull('start_date')
            ->where('start_date', '<=', $today->copy()->subYear()->addDays(self::WINDOW_DAYS))
            ->get(['id', 'name', 'photo', 'start_date'])
            ->map(function ($e) use ($within, $today) {
                $in = $within($e->start_date);
                if ($in === null) {
                    return null;
                }
                $years = $e->start_date->diffInYears($today->copy()->addDays($in));

                return $years >= 1
                    ? ['name' => $e->name, 'avatar' => $e->avatarUrl(), 'id' => $e->id, 'in' => $in, 'years' => (int) round($years)]
                    : null;
            })->filter()->sortBy('in')->values();

        $newcomers = (clone $base)->whereNotNull('start_date')
            ->whereBetween('start_date', [$today->copy()->subDays(30), $today])
            ->orderByDesc('start_date')->limit(6)->get(['id', 'name', 'photo', 'start_date'])
            ->map(fn ($e) => ['name' => $e->name, 'avatar' => $e->avatarUrl(), 'id' => $e->id, 'since' => $e->start_date]);

        return compact('birthdays', 'anniversaries', 'newcomers');
    }

    /** Hal yang menunggu tindakan pengguna ini: persetujuan, onboarding, draft cuti, pengumuman belum dibaca. */
    public function actions(User $user): array
    {
        $out = [];

        $engine = app(ApprovalEngine::class);
        $pending = $engine->pendingStepsFor($user)->with('request')->limit(100)->get()
            ->filter(fn ($s) => $engine->canActOn($s, $user))->count();
        if ($pending > 0) {
            $out[] = ['n' => $pending, 'tone' => 'warn', 'label' => __('Persetujuan menunggu keputusan Anda'), 'cta' => __('Buka kotak persetujuan'), 'url' => route('approval.inbox.index')];
        }

        $employee = $user->employee;
        if ($employee) {
            $ob = $employee->onboardingTasks()->where('is_done', false)->count();
            if ($ob > 0) {
                $out[] = ['n' => $ob, 'tone' => 'info', 'label' => __('Langkah onboarding belum selesai'), 'cta' => __('Lanjutkan'), 'url' => route('onboarding.mine')];
            }
            $draft = \App\Models\HR\LeaveRequest::where('employee_id', $employee->id)->where('status', 'draft')->count();
            if ($draft > 0) {
                $out[] = ['n' => $draft, 'tone' => 'info', 'label' => __('Pengajuan cuti masih draft'), 'cta' => __('Selesaikan'), 'url' => route('leave.mine.index')];
            }
        }

        if ($user->can('employee-master.edit')) {
            $tk = \App\Models\HrTicket::whereIn('status', ['open', 'in_progress'])->count();
            if ($tk > 0) {
                $out[] = ['n' => $tk, 'tone' => 'warn', 'label' => __('Tiket HR aktif'), 'cta' => __('Kelola tiket'), 'url' => route('tickets.manage')];
            }
            $lr = \App\Models\LetterRequest::where('status', 'pending')->count();
            if ($lr > 0) {
                $out[] = ['n' => $lr, 'tone' => 'warn', 'label' => __('Permintaan surat menunggu'), 'cta' => __('Proses'), 'url' => route('appraisal.letter-requests.index')];
            }
        }
        if ($employee) {
            $mine = \App\Models\HrTicket::where('employee_id', $employee->id)->where('status', 'resolved')->count();
            if ($mine > 0) {
                $out[] = ['n' => $mine, 'tone' => 'info', 'label' => __('Tiket Anda sudah dijawab'), 'cta' => __('Lihat'), 'url' => route('tickets.index')];
            }
            $cx = \Illuminate\Support\Facades\Schema::hasTable('employee_certifications')
                ? \App\Models\EmployeeCertification::where('employee_id', $employee->id)->attention()->count() : 0;
            if ($cx > 0) {
                $out[] = ['n' => $cx, 'tone' => 'warn', 'label' => __('Sertifikasi segera habis / kedaluwarsa'), 'cta' => __('Periksa'), 'url' => route('certifications.mine')];
            }
        }

        $read = \App\Models\AnnouncementRead::where('user_id', $user->id)->pluck('announcement_id');
        $unread = Announcement::published()->visibleTo($user)->whereNotIn('id', $read)->count();
        if ($unread > 0) {
            $out[] = ['n' => $unread, 'tone' => 'info', 'label' => __('Pengumuman belum dibaca'), 'cta' => __('Baca'), 'url' => route('announcements.index')];
        }

        return $out;
    }


    /** Sapaan hari besar dari kalender libur nasional (hari-H atau besoknya). */
    public function season(): ?array
    {
        $today = now()->startOfDay();
        $hol = \App\Models\HR\PublicHoliday::between($today, $today->copy()->addDay());
        $todayName = $hol[$today->toDateString()] ?? null;
        $tomName = $hol[$today->copy()->addDay()->toDateString()] ?? null;

        if ($todayName) {
            $n = mb_strtolower($todayName);
            $msg = match (true) {
                str_contains($n, 'idul fitri'), str_contains($n, 'idulfitri'), str_contains($n, 'lebaran') => __('Selamat Hari Raya Idulfitri! Mohon maaf lahir dan batin.'),
                str_contains($n, 'idul adha'), str_contains($n, 'iduladha') => __('Selamat Hari Raya Iduladha!'),
                str_contains($n, 'natal') => __('Selamat Natal! Semoga damai dan sukacita menyertai Anda.'),
                str_contains($n, 'tahun baru') && ! str_contains($n, 'imlek') && ! str_contains($n, 'islam') => __('Selamat Tahun Baru! Semoga tahun ini penuh kebaikan.'),
                str_contains($n, 'imlek') => __('Gong Xi Fa Cai! Selamat Tahun Baru Imlek.'),
                str_contains($n, 'kemerdekaan') => __('Dirgahayu Republik Indonesia! Merdeka!'),
                default => __('Selamat memperingati :name.', ['name' => $todayName]),
            };

            return ['today' => true, 'text' => $msg];
        }
        if ($tomName) {
            return ['today' => false, 'text' => __('Besok libur nasional: :name.', ['name' => $tomName])];
        }

        return null;
    }

    /** Rekan yang tidak masuk hari ini (cuti/izin/sakit disetujui) + yang kembali besok. */
    public function outToday(User $user, ?Employee $employee): array
    {
        $today = today();
        $isHr = $user->hasAnyRole(['admin', 'hr_manager', 'hr_admin']);

        $ids = Employee::where('is_active', true)
            ->when($employee, fn ($q) => $q->where('id', '!=', $employee->id))
            ->when(! $isHr, function ($q) use ($employee) {
                if (! $employee) {
                    return $q->whereRaw('1 = 0');
                }

                return $q->where(function ($w) use ($employee) {
                    $w->where('manager_id', $employee->id)
                        ->when($employee->department_id, fn ($x, $d) => $x->orWhere('department_id', $d))
                        ->when($employee->manager_id, fn ($x, $m) => $x->orWhere('id', $m)->orWhere('manager_id', $m));
                });
            })->pluck('id');

        $leaves = \App\Models\HR\LeaveRequest::with(['employee:id,name', 'leaveType:id,name'])
            ->whereIn('employee_id', $ids)->whereIn('status', ['approved', 'approved_hr'])
            ->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)
            ->orderBy('end_date')->limit(40)->get();

        $map = fn ($l) => ['name' => $l->employee?->name, 'type' => $l->leaveType?->name, 'until' => $l->end_date];

        return [
            'today' => $leaves->map($map)->filter(fn ($r) => $r['name'])->values(),
            'back'  => $leaves->filter(fn ($l) => $l->end_date->isSameDay($today))->map($map)->filter(fn ($r) => $r['name'])->values(),
            'hr'    => $isHr,
        ];
    }

    /** Kartu denyut mingguan: hanya bila tabel ada dan user belum menjawab minggu ini. */
    public function pulse(User $user): ?array
    {
        if (! \App\Models\PulseCheck::ready()) {
            return null;
        }
        $done = \App\Models\PulseCheck::where('user_id', $user->id)->where('week', \App\Models\PulseCheck::currentWeek())->exists();

        return $done ? null : ['faces' => \App\Models\PulseCheck::FACES];
    }

    /** Momen pribadi hari ini: ulang tahun, hari jadi kerja, cuti baru disetujui → dasar confetti & banner. */
    public function moment(?Employee $employee): array
    {
        $out = ['birthday' => false, 'anniversary' => null, 'welcome' => false, 'milestone' => null, 'season' => null, 'keys' => []];
        if (! $employee) {
            return $out;
        }
        $today = now();
        if ($employee->birth_date && $employee->birth_date->format('m-d') === $today->format('m-d')) {
            $out['birthday'] = true;
            $out['keys'][] = 'bday-' . $today->toDateString();
        }
        if ($employee->start_date && $employee->start_date->format('m-d') === $today->format('m-d') && $employee->start_date->year < $today->year) {
            $out['anniversary'] = $today->year - $employee->start_date->year;
            $out['keys'][] = 'anniv-' . $today->toDateString();
        }
        $out['season'] = $this->season();
        if ($out['season'] && $out['season']['today']) {
            $out['keys'][] = 'season-' . $today->toDateString();
        }
        // Karyawan baru: 14 hari pertama → kartu sambutan.
        if ($employee->start_date && $employee->start_date->lte($today) && $employee->start_date->diffInDays($today) <= 14) {
            $out['welcome'] = true;
            $out['keys'][] = 'welcome-' . $employee->id;
        }
        // Hari jadi besar (1,3,5,10,15,20,25,30 th): banner bertahan 7 hari setelah tanggalnya.
        if ($employee->start_date && ! $out['anniversary']) {
            foreach ([1, 3, 5, 10, 15, 20, 25, 30] as $yr) {
                $d = $employee->start_date->copy()->addYears($yr);
                if ($d->lte($today) && $d->diffInDays($today) <= 7) {
                    $out['milestone'] = $yr;
                    $out['keys'][] = 'mile-' . $yr . '-' . $employee->id;
                }
            }
        }
        $approved = \App\Models\HR\LeaveRequest::where('employee_id', $employee->id)
            ->whereIn('status', ['approved', 'approved_hr'])->where('updated_at', '>=', now()->subDays(3))->pluck('id');
        foreach ($approved as $id) {
            $out['keys'][] = 'leave-' . $id;
        }
        $out['leaveApproved'] = $approved->count();
        $out['wishes'] = \App\Models\HR\Kudos::with('fromEmployee:id,name')->where('to_employee_id', $employee->id)
            ->where('category', 'birthday')->where('created_at', '>=', now()->subDays(7))->latest('id')->limit(6)->get()
            ->map(fn ($k) => ['name' => $k->fromEmployee?->name, 'message' => $k->message])->filter(fn ($w) => $w['name'])->values();

        return $out;
    }

    /** Ringkasan pribadi: sisa cuti, absen hari ini, slip gaji terakhir. */
    public function mine(?Employee $employee): ?array
    {
        if (! $employee) {
            return null;
        }

        $bal = LeaveBalance::with('leaveType')
            ->where('employee_id', $employee->id)->where('year', now()->year)->get()
            ->filter(fn ($b) => $b->leaveType && $b->leaveType->is_active);
        $annual = $bal->first(fn ($b) => preg_match('/tahunan|annual/i', $b->leaveType->name))
            ?? $bal->sortByDesc(fn ($b) => (float) $b->allocated)->first();

        $att = AttendanceRecord::where('employee_id', $employee->id)->whereDate('date', today())->first();

        $slip = PayrollSlip::where('employee_id', $employee->id)
            ->whereHas('period', fn ($q) => $q->where('status', 'closed'))
            ->latest('id')->with('period')->first();

        $tasks = $employee->onboardingTasks()->get(['id', 'is_done']);

        $payday = null;
        $pd = (int) \App\Models\HR\PayrollSetting::get('pay_day', '0');
        if ($pd >= 1 && $pd <= 31) {
            $today = today();
            $next = $today->copy()->day(min($pd, $today->daysInMonth));
            if ($next->lt($today)) {
                $m = $today->copy()->addMonthNoOverflow()->startOfMonth();
                $next = $m->copy()->day(min($pd, $m->daysInMonth));
            }
            $ready = $slip && $slip->period && (int) $slip->period->year === $today->year && (int) $slip->period->month === $today->month;
            $payday = ['days' => (int) $today->diffInDays($next), 'date' => $next, 'slip_ready' => $ready];
        }

        $med = $employee->user_id ? \App\Models\Reimbursement\ReimbursementBalance::forUser((int) $employee->user_id) : null;
        $complete = app(ProfileCompleteness::class)->for($employee);

        return [
            'onboarding' => $tasks->count() && $tasks->where('is_done', false)->count()
                ? ['done' => $tasks->where('is_done', true)->count(), 'total' => $tasks->count()] : null,
            'leave'      => $annual ? ['name' => $annual->leaveType->name, 'remaining' => $annual->getRemaining(), 'allocated' => (float) $annual->allocated] : null,
            'attendance' => $att ? ['status' => $att->status, 'check_in' => $att->check_in, 'check_out' => $att->check_out] : null,
            'slip'       => $slip,
            'payday'     => $payday,
            'medical'    => $med ? ['remaining' => (int) $med->remaining_balance, 'initial' => (int) $med->initial_balance] : null,
            'complete'   => $complete['pct'] < 100 ? $complete : null,
        ];
    }
}
