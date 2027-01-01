<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeCertification;
use App\Models\User;
use App\Models\HR\LeaveRequest;
use App\Models\HR\PublicHoliday;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Kalender bulanan: libur nasional, cuti rekan satu departemen (HR: semua), dan ulang tahun. */
class TeamCalendarController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('m')) ? Carbon::createFromFormat('Y-m-d', $request->query('m') . '-01')->startOfDay() : now()->startOfMonth();
        $from = $month->copy()->startOfMonth();
        $to   = $month->copy()->endOfMonth();

        $me = $user->employee;
        $isHr = $user->hasAnyRole(['admin', 'hr_manager', 'hr_admin']);
        $companies = $isHr ? Company::where('is_active', true)->orderBy('name')->get() : collect();
        $companyId = $isHr ? ($request->filled('company') ? (int) $request->company : null) : $me?->company_id;

        $events = $this->eventsFor($user, $from, $to, $companyId);

        $weeks = [];
        $cursor = $from->copy()->startOfWeek(Carbon::MONDAY);
        $last = $to->copy()->endOfWeek(Carbon::SUNDAY);
        while ($cursor->lte($last)) {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                $key = $cursor->toDateString();
                $week[] = ['date' => $cursor->copy(), 'in' => $cursor->month === $month->month, 'events' => $events[$key] ?? []];
                $cursor->addDay();
            }
            $weeks[] = $week;
        }

        ksort($events);

        return view('team-calendar.index', [
            'month' => $month, 'weeks' => $weeks, 'agenda' => $events, 'isHr' => $isHr,
            'companies' => $companies, 'companyId' => $companyId,
            'prev' => $month->copy()->subMonth()->format('Y-m'), 'next' => $month->copy()->addMonth()->format('Y-m'),
            'scopeLabel' => $isHr ? ($companyId ? $companies->firstWhere('id', $companyId)?->name : __('Semua perusahaan')) : ($me?->department?->name ?? __('Anda')),
        ]);
    }

    /** Token pribadi untuk langganan kalender (Google/Outlook/Apple). POST = buat/ganti, DELETE = cabut. */
    public function subscribe(Request $request)
    {
        $user = $request->user();
        if ($request->isMethod('delete')) {
            $user->forceFill(['calendar_token' => null])->save();

            return back()->with('status', __('Langganan kalender dicabut. Tautan lama tidak berlaku lagi.'));
        }
        $user->forceFill(['calendar_token' => Str::random(48)])->save();

        return back()->with('status', __('Tautan langganan kalender dibuat.'))->with('cal_url', route('team-calendar.feed', $user->calendar_token));
    }

    /** Feed iCal (.ics) — publik berbasis token rahasia; isinya sama dengan Kalender Tim pemilik token. */
    public function feed(string $token)
    {
        $user = User::where('calendar_token', $token)->first();
        abort_unless($user && strlen($token) >= 32, 404);

        $from = now()->subMonth()->startOfMonth();
        $to = now()->addMonths(6)->endOfMonth();
        $isHr = $user->hasAnyRole(['admin', 'hr_manager', 'hr_admin']);
        $events = $this->eventsFor($user, $from, $to, $isHr ? null : $user->employee?->company_id);

        $esc = fn (string $t) => addcslashes(preg_replace('/\s+/', ' ', $t), ",;\\");
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//ProPeople//Kalender Tim//ID', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:ProPeople - Kalender Tim', 'X-WR-TIMEZONE:Asia/Jakarta'];
        $stamp = gmdate('Ymd\THis\Z');
        foreach ($events as $date => $list) {
            foreach ($list as $i => $e) {
                $d = Carbon::parse($date);
                $summary = match ($e['type']) {
                    'leave' => $e['label'] . ' - ' . ($e['detail'] ?: 'Cuti'),
                    'birthday' => 'Ulang tahun ' . $e['label'],
                    'cert' => 'Sertifikasi habis: ' . $e['label'],
                    'contract' => 'Kontrak berakhir: ' . $e['label'],
                    default => $e['label'],
                };
                $lines[] = 'BEGIN:VEVENT';
                $lines[] = 'UID:' . md5($date . $e['type'] . $e['label'] . $e['detail'] . $i) . '@propeople';
                $lines[] = 'DTSTAMP:' . $stamp;
                $lines[] = 'DTSTART;VALUE=DATE:' . $d->format('Ymd');
                $lines[] = 'DTEND;VALUE=DATE:' . $d->copy()->addDay()->format('Ymd');
                $lines[] = 'SUMMARY:' . $esc($summary);
                $lines[] = 'TRANSP:TRANSPARENT';
                $lines[] = 'END:VEVENT';
            }
        }
        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines) . "\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="propeople-kalender.ics"',
            'Cache-Control' => 'private, max-age=900',
        ]);
    }

    /**
     * Kumpulkan event kalender pada rentang tanggal: libur, cuti rekan, ulang tahun,
     * sertifikasi kedaluwarsa (pribadi; HR = semua), dan kontrak berakhir (khusus HR).
     *
     * @return array<string, list<array{type:string,label:string,detail:string}>>
     */
    public function eventsFor(User $user, Carbon $from, Carbon $to, ?int $companyId): array
    {
        $me = $user->employee;
        $isHr = $user->hasAnyRole(['admin', 'hr_manager', 'hr_admin']);

        $people = Employee::query()->where('is_active', true)
            ->when($companyId, fn ($q, $c) => $q->where('company_id', $c));
        if (! $isHr) {
            $people = $me?->department_id
                ? $people->where('department_id', $me->department_id)
                : $people->where('id', $me?->id ?? 0);
        }
        $peopleIds = (clone $people)->pluck('id');

        $events = [];
        $add = function (string $date, string $type, string $label, string $detail = '') use (&$events) {
            $events[$date][] = ['type' => $type, 'label' => $label, 'detail' => $detail];
        };

        foreach (PublicHoliday::between($from, $to) as $date => $name) {
            $add($date, 'holiday', $name);
        }

        LeaveRequest::with(['employee:id,name', 'leaveType:id,name'])
            ->whereIn('employee_id', $peopleIds)->whereIn('status', ['approved', 'approved_hr'])
            ->whereDate('start_date', '<=', $to)->whereDate('end_date', '>=', $from)->get()
            ->each(function ($l) use ($from, $to, $add) {
                if (! $l->employee) {
                    return;
                }
                $d = $l->start_date->copy()->max($from);
                $end = $l->end_date->copy()->min($to);
                for (; $d->lte($end); $d->addDay()) {
                    if (! $d->isWeekend()) {
                        $add($d->toDateString(), 'leave', $l->employee->name, $l->leaveType?->name ?? __('Cuti'));
                    }
                }
            });

        // Ulang tahun: sesama perusahaan, tiap bulan dalam rentang.
        $birthScope = $isHr ? $companyId : $me?->company_id;
        for ($m = $from->copy()->startOfMonth(); $m->lte($to); $m->addMonth()) {
            Employee::query()->where('is_active', true)->whereMonth('birth_date', $m->month)
                ->when($birthScope, fn ($q, $c) => $q->where('company_id', $c))
                ->get(['id', 'name', 'birth_date'])
                ->each(function ($e) use ($m, $add, $from, $to) {
                    $date = $m->copy()->day(min($e->birth_date->day, $m->daysInMonth));
                    if ($date->between($from->copy()->startOfDay(), $to->copy()->endOfDay())) {
                        $add($date->toDateString(), 'birthday', $e->name);
                    }
                });
        }

        // Sertifikasi kedaluwarsa: milik sendiri (HR: semua karyawan aktif pada lingkup PT).
        if (\Illuminate\Support\Facades\Schema::hasTable('employee_certifications')) {
            EmployeeCertification::with('employee:id,name')->whereNotNull('expires_at')
                ->whereDate('expires_at', '>=', $from)->whereDate('expires_at', '<=', $to)
                ->when($isHr, fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('is_active', true)->when($companyId, fn ($x, $c) => $x->where('company_id', $c))),
                    fn ($q) => $q->where('employee_id', $me?->id ?? 0))
                ->get()->each(fn ($c) => $add($c->expires_at->toDateString(), 'cert', $isHr ? ($c->employee?->name ?? '') . ' · ' . $c->name : $c->name, $c->categoryLabel()));
        }

        // Kontrak berakhir: khusus HR.
        if ($isHr) {
            Employee::query()->where('is_active', true)->whereNotNull('contract_end_date')
                ->whereDate('contract_end_date', '>=', $from)->whereDate('contract_end_date', '<=', $to)
                ->when($companyId, fn ($q, $c) => $q->where('company_id', $c))
                ->get(['id', 'name', 'contract_end_date'])
                ->each(fn ($e) => $add($e->contract_end_date->toDateString(), 'contract', $e->name));
        }

        ksort($events);

        return $events;
    }
}
