<?php

namespace App\Http\Controllers\Recruitment;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeFollowupForm;

/** Admin HR: buat / perbarui link form lanjutan untuk karyawan hasil konversi kandidat. */
class EmployeeFollowupController extends Controller
{
    public function generate(Employee $employee)
    {
        EmployeeFollowupForm::issueFor($employee, auth()->id());

        return back()->with('success', 'Link form lanjutan dibuat ulang (berlaku ' . EmployeeFollowupForm::VALID_DAYS . ' hari). Link lama tidak berlaku lagi.');
    }
}
