<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\HR\AttendanceRecord;
use App\Models\HR\Kudos;
use App\Models\HR\LeaveBalance;
use App\Models\HR\LeaveRequest;
use Illuminate\Http\Request;

/** "Tim Saya" — ringkasan bawahan langsung untuk manajer. */
class TeamController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user()->employee;
        abort_unless($me, 403, __('Akun Anda belum terhubung ke data karyawan.'));

        $team = Employee::where('manager_id', $me->id)->where('is_active', true)->with(['position:id,name', 'department:id,name'])->orderBy('name')->get();
        $ids = $team->pluck('id');
        $today = today();

        $att = AttendanceRecord::whereIn('employee_id', $ids)->whereDate('date', $today)->get()->keyBy('employee_id');
        $leaves = LeaveRequest::with('leaveType:id,name')->whereIn('employee_id', $ids)->whereIn('status', ['approved', 'approved_hr'])
            ->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)->get()->keyBy('employee_id');
        $lateMonth = AttendanceRecord::whereIn('employee_id', $ids)->where('status', 'telat')->whereYear('date', $today->year)->whereMonth('date', $today->month)
            ->selectRaw('employee_id, count(*) c')->groupBy('employee_id')->pluck('c', 'employee_id');
        $kudos = Kudos::whereIn('to_employee_id', $ids)->where('category', '!=', 'birthday')->where('created_at', '>=', now()->subDays(30))->count();

        $bal = LeaveBalance::with('leaveType')->whereIn('employee_id', $ids)->where('year', $today->year)->get()
            ->filter(fn ($b) => $b->leaveType && $b->leaveType->is_active)->groupBy('employee_id')
            ->map(function ($g) {
                $a = $g->first(fn ($b) => preg_match('/tahunan|annual/i', $b->leaveType->name)) ?? $g->sortByDesc(fn ($b) => (float) $b->allocated)->first();

                return $a ? $a->getRemaining() : null;
            });

        $rows = $team->map(function ($e) use ($att, $leaves, $lateMonth, $bal, $today) {
            $state = 'unknown';
            $label = null;
            if ($leaves->has($e->id)) {
                $state = 'leave';
                $label = $leaves[$e->id]->leaveType?->name;
            } elseif ($att->has($e->id)) {
                $s = $att[$e->id]->status;
                $state = in_array($s, ['hadir', 'telat'], true) ? ($s === 'telat' ? 'late' : 'present') : ($s === 'alpha' ? 'absent' : 'leave');
                $label = __(AttendanceRecord::$statusLabels[$s] ?? $s);
            }
            $ends = $e->contract_end_date && $e->contract_end_date->between($today, $today->copy()->addDays(60)) ? (int) $today->diffInDays($e->contract_end_date) : null;

            return ['e' => $e, 'state' => $state, 'label' => $label, 'late_month' => (int) ($lateMonth[$e->id] ?? 0), 'balance' => $bal[$e->id] ?? null, 'ends_in' => $ends];
        });

        $sum = [
            'total' => $rows->count(),
            'present' => $rows->whereIn('state', ['present', 'late'])->count(),
            'leave' => $rows->where('state', 'leave')->count(),
            'unknown' => $rows->where('state', 'unknown')->count(),
            'ending' => $rows->whereNotNull('ends_in')->count(),
            'kudos' => $kudos,
        ];

        return view('team.index', compact('rows', 'sum'));
    }
}
