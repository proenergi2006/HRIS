<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Employee;
use App\Models\HR\LeaveRequest;
use App\Models\HR\PublicHoliday;
use Carbon\Carbon;
use Illuminate\Http\Request;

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

        // Peserta: HR = semua (opsional per PT); lainnya = satu departemen (bila tak punya departemen: diri sendiri).
        $people = Employee::query()->where('is_active', true)
            ->when($companyId, fn ($q, $c) => $q->where('company_id', $c));
        if (! $isHr) {
            $people = $me?->department_id
                ? $people->where('department_id', $me->department_id)
                : $people->where('id', $me?->id ?? 0);
        }
        $peopleIds = (clone $people)->pluck('id');

        $events = []; // 'Y-m-d' => [ [type,label,detail], ... ]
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

        // Ulang tahun: sesama perusahaan (bukan hanya departemen), sama seperti widget dashboard.
        Employee::query()->where('is_active', true)->whereMonth('birth_date', $month->month)
            ->when($isHr ? $companyId : $me?->company_id, fn ($q, $c) => $q->where('company_id', $c))
            ->get(['id', 'name', 'birth_date'])
            ->each(function ($e) use ($month, $add) {
                $day = min($e->birth_date->day, $month->daysInMonth);
                $add($month->copy()->day($day)->toDateString(), 'birthday', $e->name);
            });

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
}
