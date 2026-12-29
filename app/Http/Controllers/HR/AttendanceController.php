<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Employee;
use App\Models\HR\AttendanceRecord;
use App\Models\HR\RosterEntry;
use App\Models\HR\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $companies  = Company::where('is_active', true)->get();
        $companyId  = $request->get('company_id', $companies->first()?->id);
        $month      = (int) $request->get('month', now()->month);
        $year       = (int) $request->get('year', now()->year);

        $employees = Employee::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Build rekap: employee -> array of days in month
        // Carbon, bukan cal_days_in_month(): ekstensi PHP `calendar` tidak terpasang di Docker produksi.
        $daysInMonth = \Carbon\Carbon::create($year, $month, 1)->daysInMonth;
        $records = AttendanceRecord::where('company_id', $companyId)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->get()
            ->groupBy('employee_id');

        $devices  = \App\Models\HR\AttendanceDevice::orderBy('name')->get();
        $branches = \App\Models\Branch::active()->orderBy('name')->get();

        return view('hr.attendance.index', compact(
            'companies', 'companyId', 'month', 'year',
            'employees', 'records', 'daysInMonth', 'devices', 'branches'
        ));
    }

    /** Kalender kotak-kotak per karyawan: status tiap tanggal + input langsung dari kotak tanggal. */
    public function calendar(Request $request)
    {
        $companies  = Company::where('is_active', true)->get();
        $companyId  = (int) $request->get('company_id', $companies->first()?->id);
        $month      = max(1, min(12, (int) $request->get('month', now()->month)));
        $year       = (int) $request->get('year', now()->year);

        $employees  = Employee::where('company_id', $companyId)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'nip']);
        $employee   = $employees->firstWhere('id', (int) $request->get('employee_id')) ?? $employees->first();

        $start = \Carbon\Carbon::create($year, $month, 1)->startOfDay();
        $end   = $start->copy()->endOfMonth();

        $records = $employee
            ? AttendanceRecord::where('employee_id', $employee->id)->whereBetween('date', [$start, $end])->get()->keyBy(fn ($r) => $r->date->toDateString())
            : collect();

        // Cuti/izin yang sudah disetujui, untuk tanggal yang belum punya catatan absensi.
        $leaves = $employee
            ? \App\Models\HR\LeaveRequest::with('leaveType')->where('employee_id', $employee->id)
                ->whereIn('status', ['approved', 'approved_hr'])
                ->whereDate('start_date', '<=', $end)->whereDate('end_date', '>=', $start)->get()
            : collect();

        $summary = $records->groupBy('status')->map->count();

        return view('hr.attendance.calendar', compact(
            'companies', 'companyId', 'month', 'year', 'employees', 'employee', 'start', 'end', 'records', 'leaves', 'summary'
        ));
    }

    /** Export Excel absensi harian: filter PT, rentang tanggal, cabang, mesin, atau karyawan. */
    public function export(Request $request)
    {
        $data = $request->validate([
            'company_id'  => 'nullable|exists:companies,id',
            'from'        => 'required|date',
            'to'          => 'required|date|after_or_equal:from',
            'branch_id'   => 'nullable|exists:branches,id',
            'device_id'   => 'nullable|exists:attendance_devices,id',
            'employee_id' => 'nullable|exists:employees,id',
        ]);

        $records = AttendanceRecord::with(['employee.branchLocation', 'employee.department', 'shift', 'checkInDevice', 'checkOutDevice'])
            ->whereBetween('date', [$data['from'], $data['to']])
            ->when($data['company_id'] ?? null, fn ($q, $v) => $q->where('company_id', $v))
            ->when($data['employee_id'] ?? null, fn ($q, $v) => $q->where('employee_id', $v))
            ->when($data['branch_id'] ?? null, fn ($q, $v) => $q->whereHas('employee', fn ($e) => $e->where('branch_id', $v)))
            ->when($data['device_id'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('check_in_device_id', $v)->orWhere('check_out_device_id', $v)))
            ->orderBy('date')
            ->get()
            ->sortBy([['date', 'asc'], [fn ($a, $b) => strcmp($a->employee?->name ?? '', $b->employee?->name ?? ''), 'asc']])
            ->values();

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\AttendanceExport($records),
            'absensi_' . $data['from'] . '_sd_' . $data['to'] . '.xlsx'
        );
    }

    public function create(Request $request)
    {
        $companies = Company::where('is_active', true)->get();
        $companyId = $request->get('company_id', $companies->first()?->id);
        $employees = Employee::where('company_id', $companyId)
            ->where('is_active', true)->orderBy('name')->get();

        return view('hr.attendance.create', compact('companies', 'companyId', 'employees'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'company_id'       => 'required|exists:companies,id',
            'employee_id'      => 'required|exists:employees,id',
            'date'             => 'required|date',
            'check_in'         => 'nullable|date_format:H:i',
            'check_out'        => 'nullable|date_format:H:i',
            'status'           => 'required|in:hadir,telat,izin,sakit,cuti,alpha,libur',
            'late_minutes'     => 'nullable|integer|min:0',
            'overtime_minutes' => 'nullable|integer|min:0',
            'notes'            => 'nullable|string|max:500',
        ]);

        AttendanceRecord::updateOrCreate(
            ['employee_id' => $data['employee_id'], 'date' => $data['date']],
            array_merge($data, ['source' => 'manual'])
        );

        $params = [
            'company_id' => $data['company_id'],
            'month' => date('n', strtotime($data['date'])),
            'year'  => date('Y', strtotime($data['date'])),
        ];

        if ($request->boolean('from_calendar')) {
            return redirect()->route('hr.attendance.calendar', $params + ['employee_id' => $data['employee_id']])
                ->with('success', __('Absensi :date berhasil disimpan.', ['date' => date('d/m/Y', strtotime($data['date']))]));
        }

        return redirect()->route('hr.attendance.index', $params)->with('success', __('Data absensi berhasil disimpan.'));
    }

    public function bulkStore(Request $request)
    {
        $request->validate([
            'company_id'  => 'required|exists:companies,id',
            'date'        => 'required|date',
            'attendance'  => 'required|array',
            'attendance.*.employee_id' => 'required|exists:employees,id',
            'attendance.*.status'      => 'required|in:hadir,telat,izin,sakit,cuti,alpha,libur',
            'attendance.*.check_in'    => 'nullable|date_format:H:i',
            'attendance.*.check_out'   => 'nullable|date_format:H:i',
        ]);

        $companyId = $request->company_id;
        $date      = $request->date;

        DB::transaction(function () use ($request, $companyId, $date) {
            foreach ($request->attendance as $row) {
                AttendanceRecord::updateOrCreate(
                    ['employee_id' => $row['employee_id'], 'date' => $date],
                    [
                        'company_id'       => $companyId,
                        'check_in'         => $row['check_in'] ?? null,
                        'check_out'        => $row['check_out'] ?? null,
                        'status'           => $row['status'],
                        'late_minutes'     => $row['late_minutes'] ?? 0,
                        'overtime_minutes' => $row['overtime_minutes'] ?? 0,
                        'notes'            => $row['notes'] ?? null,
                        'source'           => 'manual',
                    ]
                );
            }
        });

        return redirect()->route('hr.attendance.index', [
            'company_id' => $companyId,
            'month' => date('n', strtotime($date)),
            'year'  => date('Y', strtotime($date)),
        ])->with('success', __('Absensi :date berhasil disimpan.', ['date' => date('d/m/Y', strtotime($date))]));
    }

    public function importForm(Request $request)
    {
        $companies = Company::where('is_active', true)->get();
        $devices   = \App\Models\HR\AttendanceDevice::with('branch')->where('is_active', true)->orderBy('name')->get();
        return view('hr.attendance.import', compact('companies', 'devices'));
    }

    public function import(Request $request)
    {
        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'file'       => 'required|file|mimes:txt,dat,csv|max:10240',
            'month'      => 'required|integer|between:1,12',
            'year'       => 'required|integer|min:2020',
        ]);

        $companyId = $request->company_id;
        $content   = file_get_contents($request->file('file')->getRealPath());
        $lines     = preg_split('/\r?\n/', trim($content));

        // Format Solution X606/X601: employee_id  date  time  device  status
        // Contoh: 1    2026-07-01    08:00:10    1    0
        // status 0=check-in, 1=check-out
        $rawData = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;
            $parts = preg_split('/\s+/', $line);
            if (count($parts) < 3) continue;

            $empCode = trim($parts[0]);
            $dateStr = trim($parts[1]);
            $timeStr = substr(trim($parts[2]), 0, 5); // HH:MM
            $inOut   = isset($parts[4]) ? (int) $parts[4] : 0;

            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) continue;

            $key = $empCode . '|' . $dateStr;
            if ($inOut === 0) {
                $rawData[$key]['check_in'] = $timeStr;
            } else {
                $rawData[$key]['check_out'] = $timeStr;
            }
            $rawData[$key]['emp_code'] = $empCode;
            $rawData[$key]['date']     = $dateStr;
        }

        $imported = 0;
        $skipped  = 0;
        foreach ($rawData as $row) {
            // Cari employee by NIP / user_id
            $employee = Employee::where('company_id', $companyId)
                ->where(function ($q) use ($row) {
                    $q->where('nip', $row['emp_code'])
                      ->orWhereHas('user', fn($u) => $u->where('id', $row['emp_code']));
                })->first();

            if (! $employee) { $skipped++; continue; }

            $checkIn  = $row['check_in'] ?? null;
            $checkOut = $row['check_out'] ?? null;

            // Jam kerja dari roster shift hari itu; fallback 08:00–17:00 kalau tidak ada roster.
            $shift = RosterEntry::where('employee_id', $employee->id)
                ->where('work_date', $row['date'])->first()?->shift
                ?? Shift::where('is_active', true)
                    ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $companyId))
                    ->where('code', 'PAGI')->first();

            $startMins = $shift ? $shift->startMinutes() : 8 * 60;
            $endMins   = $shift ? $shift->endMinutes() : 17 * 60;
            $grace     = $shift?->late_grace_minutes ?? 0;

            $lateMinutes = 0;
            if ($checkIn) {
                [$h, $m] = explode(':', $checkIn);
                $arrivalMins = (int) $h * 60 + (int) $m;
                $lateMinutes = max(0, $arrivalMins - $startMins - $grace);
            }

            $overtimeMinutes = 0;
            if ($checkOut && $shift) {
                [$h, $m] = explode(':', $checkOut);
                $departMins = (int) $h * 60 + (int) $m;
                if ($shift->crosses_midnight && $departMins < $startMins) {
                    $departMins += 1440;
                }
                $overtimeMinutes = max(0, $departMins - $endMins);
            }

            AttendanceRecord::updateOrCreate(
                ['employee_id' => $employee->id, 'date' => $row['date']],
                [
                    'company_id'       => $companyId,
                    'check_in'         => $checkIn,
                    'check_out'        => $checkOut,
                    'status'           => $lateMinutes > 0 ? 'telat' : 'hadir',
                    'late_minutes'     => $lateMinutes,
                    'overtime_minutes' => $overtimeMinutes,
                    'source'           => 'import',
                    'shift_id'         => $shift?->id,
                    'scheduled_start'  => $shift?->start_time,
                    'scheduled_end'    => $shift?->end_time,
                ]
            );
            $imported++;
        }

        return redirect()->route('hr.attendance.index', [
            'company_id' => $companyId,
            'month'      => $request->month,
            'year'       => $request->year,
        ])->with('success', __('Import selesai: :imported record berhasil, :skipped karyawan tidak ditemukan.', ['imported' => $imported, 'skipped' => $skipped]));
    }
}
