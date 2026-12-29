<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\AttendancePermit;
use App\Services\ApprovalEngine;
use App\Support\ActingEmployee;
use Illuminate\Http\Request;

/** Pengajuan Izin Datang Siang / Pulang Cepat — self-service lewat Approval Engine (meniru Pengajuan Lembur). */
class AttendancePermitController extends Controller
{
    public function __construct(private ApprovalEngine $engine) {}

    public function index(Request $request)
    {
        $isHr  = $request->user()->can('attendance.view');
        $query = AttendancePermit::with(['employee', 'requestedBy']);

        if (! $isHr) {
            $employee = $request->user()->employee;
            abort_unless($employee, 403, __('Akun Anda belum terhubung ke data karyawan.'));
            $query->where('employee_id', $employee->id);
        }

        return view('hr.attendance-permit.index', ['requests' => $query->latest('date')->get(), 'isHr' => $isHr]);
    }

    public function create(Request $request)
    {
        $onBehalfOptions = ActingEmployee::options($request->user(), 'attendance.create');
        $employee = ActingEmployee::resolve($request, 'attendance.create') ?? $onBehalfOptions->first();
        abort_unless($employee, 403, __('Akun Anda belum terhubung ke data karyawan.'));

        return view('hr.attendance-permit.form', compact('employee', 'onBehalfOptions'));
    }

    public function store(Request $request)
    {
        $employee = ActingEmployee::resolve($request, 'attendance.create');
        abort_unless($employee, 403, __('Akun Anda belum terhubung ke data karyawan.'));

        $data = $request->validate([
            'type'        => ['required', \Illuminate\Validation\Rule::in(array_keys(AttendancePermit::$typeLabels))],
            'date'        => 'required|date',
            'permit_time' => 'required|date_format:H:i',
            'reason'      => 'required|string|max:1000',
        ]);
        $data['employee_id']          = $employee->id;
        $data['company_id']           = $employee->company_id;
        $data['requested_by_user_id'] = $request->user()->id;
        $data['status']               = 'draft';

        $permit = AttendancePermit::create($data);

        return redirect()->route('hr.attendance-permits.show', $permit)
            ->with('success', __('Pengajuan disimpan sebagai draft. Klik "Ajukan" untuk memulai persetujuan.'));
    }

    public function submit(Request $request, AttendancePermit $attendancePermit)
    {
        $this->authorizeOwn($request, $attendancePermit);
        abort_unless($attendancePermit->isDraft(), 422);

        $attendancePermit->update(['status' => 'pending']);
        $this->engine->start($attendancePermit);

        return redirect()->route('hr.attendance-permits.index')
            ->with('success', __('Pengajuan izin diajukan. Menunggu persetujuan atasan.'));
    }

    public function show(Request $request, AttendancePermit $attendancePermit)
    {
        $this->authorizeOwn($request, $attendancePermit);
        $attendancePermit->load(['employee', 'requestedBy', 'approvalRequest.steps.approver', 'approvalRequest.steps.actedBy']);

        return view('hr.attendance-permit.show', ['permit' => $attendancePermit]);
    }

    public function destroy(Request $request, AttendancePermit $attendancePermit)
    {
        $this->authorizeOwn($request, $attendancePermit);
        abort_unless(in_array($attendancePermit->status, ['draft', 'rejected', 'cancelled']), 422);
        $attendancePermit->delete();

        return redirect()->route('hr.attendance-permits.index')->with('success', __('Pengajuan dihapus.'));
    }

    private function authorizeOwn(Request $request, AttendancePermit $permit): void
    {
        if ($request->user()->can('attendance.view')) {
            return;
        }
        abort_unless($permit->employee_id === $request->user()->employee?->id, 403);
    }
}
