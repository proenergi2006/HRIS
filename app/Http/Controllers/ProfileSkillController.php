<?php

namespace App\Http\Controllers;

use App\Models\EmployeeSkill;
use Illuminate\Http\Request;

/** Karyawan mengelola tag keahlian miliknya sendiri ("Tanya saya tentang…"). */
class ProfileSkillController extends Controller
{
    public function store(Request $request)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403);
        $data = $request->validate(['name' => 'required|string|max:40']);
        $names = collect(preg_split('/[,\n]+/', $data['name']))->map(fn ($n) => trim(strip_tags($n)))->filter()->unique()->take(5);

        $have = EmployeeSkill::where('employee_id', $employee->id)->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
        $count = count($have);
        foreach ($names as $n) {
            if ($count >= 20) {
                return back()->with('error', __('Maksimal 20 keahlian.'));
            }
            if (in_array(mb_strtolower($n), $have, true)) {
                continue;
            }
            EmployeeSkill::create(['employee_id' => $employee->id, 'name' => mb_substr($n, 0, 40), 'proficiency' => 'intermediate']);
            $count++;
        }

        return back()->with('success', __('Keahlian disimpan.'));
    }

    public function destroy(Request $request, EmployeeSkill $skill)
    {
        abort_unless($request->user()->employee && $skill->employee_id === $request->user()->employee->id, 403);
        $skill->delete();

        return back()->with('success', __('Keahlian dihapus.'));
    }
}
