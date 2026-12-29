<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Company;
use App\Models\HR\AttendanceDevice;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceDeviceController extends Controller
{
    public function index()
    {
        return view('hr.attendance.devices', [
            'devices'   => AttendanceDevice::with('company', 'branch')->orderBy('name')->get(),
            'companies' => Company::orderBy('name')->get(['id', 'name']),
            'branches'  => Branch::where('is_active', true)->orderBy('name')->get(['id', 'name', 'company_id']),
        ]);
    }

    private function rules(?AttendanceDevice $device = null): array
    {
        return [
            'cloud_id'   => ['required', 'string', 'max:50', Rule::unique('attendance_devices', 'cloud_id')->ignore($device?->id)],
            'name'       => 'required|string|max:100',
            'company_id' => 'nullable|exists:companies,id',
            'branch_id'  => 'nullable|exists:branches,id',
            'timezone'   => ['required', Rule::in(array_keys(AttendanceDevice::$timezones))],
            'is_active'  => 'nullable|boolean',
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = $request->boolean('is_active', true);
        AttendanceDevice::create($data);

        return back()->with('success', __('Mesin ditambahkan.'));
    }

    public function update(Request $request, AttendanceDevice $device)
    {
        $data = $request->validate($this->rules($device));
        $data['is_active'] = $request->boolean('is_active');
        $device->update($data);

        return back()->with('success', __('Mesin diperbarui.'));
    }

    public function destroy(AttendanceDevice $device)
    {
        $device->delete();

        return back()->with('success', __('Mesin dihapus.'));
    }
}
