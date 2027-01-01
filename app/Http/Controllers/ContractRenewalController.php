<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Appraisal\EmployeeLetterController;
use App\Http\Controllers\HR\OffboardingController;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\EmployeeLetter;
use App\Models\LetterTemplate;
use App\Models\User;
use App\Notifications\GenericNotification;
use App\Services\EmployeeHistoryLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Satu alur keputusan saat kontrak/probation berakhir: perpanjang, angkat tetap, atau akhiri. */
class ContractRenewalController extends Controller
{
    public function form(Employee $employee)
    {
        $employee->load(['position:id,name', 'company:id,name', 'manager:id,name']);
        $current = $employee->contracts()->where('status', 'active')->latest('id')->first();

        return view('hr-workspace.contract-renewal', [
            'employee' => $employee, 'current' => $current,
            'types' => EmployeeContract::$typeLabels,
            'templates' => LetterTemplate::where('is_active', true)->orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function store(Request $request, Employee $employee)
    {
        $data = $request->validate([
            'decision'     => 'required|in:renew,permanent,terminate',
            'new_end_date' => 'required_if:decision,renew|nullable|date',
            'contract_type' => 'nullable|in:' . implode(',', array_keys(EmployeeContract::$typeLabels)),
            'number'       => 'nullable|string|max:100',
            'notes'        => 'nullable|string|max:1000',
            'template_id'  => 'nullable|exists:letter_templates,id',
        ]);

        $oldEnd = $employee->contract_end_date;
        if ($data['decision'] === 'renew' && $oldEnd && \Carbon\Carbon::parse($data['new_end_date'])->lte($oldEnd)) {
            return back()->withInput()->withErrors(['new_end_date' => __('Tanggal berakhir baru harus setelah tanggal berakhir saat ini.')]);
        }

        $oldStatus = (string) $employee->employment_status;
        $letter = null;

        DB::transaction(function () use ($data, $employee, $oldEnd, &$letter, $request) {
            $closeAs = $data['decision'] === 'terminate' ? 'expired' : 'renewed';
            $employee->contracts()->where('status', 'active')->update(['status' => $closeAs]);

            if ($data['decision'] === 'renew') {
                $type = $data['contract_type'] ?: 'pkwt';
                EmployeeContract::create([
                    'employee_id' => $employee->id, 'contract_type' => $type, 'number' => $data['number'] ?? null,
                    'start_date' => ($oldEnd ?? today())->copy()->addDay()->toDateString(), 'end_date' => $data['new_end_date'],
                    'status' => 'active', 'notes' => $data['notes'] ?? null,
                ]);
                $employee->update(['contract_end_date' => $data['new_end_date'], 'employment_status' => $type === 'probation' ? 'probation' : 'contract']);
            } elseif ($data['decision'] === 'permanent') {
                EmployeeContract::create([
                    'employee_id' => $employee->id, 'contract_type' => 'pkwtt', 'number' => $data['number'] ?? null,
                    'start_date' => today()->toDateString(), 'end_date' => null, 'status' => 'active', 'notes' => $data['notes'] ?? null,
                ]);
                $employee->update(['contract_end_date' => null, 'employment_status' => 'permanent']);
            } else {
                OffboardingController::materialize($employee);
            }

            if (! empty($data['template_id']) && $data['decision'] !== 'terminate') {
                $tpl = LetterTemplate::find($data['template_id']);
                $ctl = app(EmployeeLetterController::class);
                $employee->refresh();
                $letter = EmployeeLetter::create([
                    'employee_id' => $employee->id, 'letter_template_id' => $tpl->id, 'letter_number' => $ctl->generateNumber($employee),
                    'category' => $tpl->category, 'title' => $tpl->title, 'body' => $ctl->merge($tpl->body, $employee),
                    'issued_date' => today(), 'issued_by_user_id' => $request->user()->id,
                ]);
            }
        });

        $employee->refresh()->loadMissing('user', 'manager.user');
        $label = ['renew' => __('diperpanjang sampai :d', ['d' => $employee->contract_end_date?->format('d/m/Y')]), 'permanent' => __('diangkat menjadi karyawan tetap'), 'terminate' => __('tidak diperpanjang (proses clearance dimulai)')][$data['decision']];
        EmployeeHistoryLogger::record($employee, 'employee_status', $oldStatus, (string) $employee->employment_status, today(), $data['decision'] === 'terminate' ? __('Kontrak tidak diperpanjang') : ($data['notes'] ?? null));

        $msg = __('Kontrak :n :l.', ['n' => $employee->name, 'l' => $label]);
        $to = collect([$employee->user, $employee->manager?->user])->filter()->unique('id');
        foreach ($to as $u) {
            $u->notify(new GenericNotification(__('Keputusan kontrak'), $msg, $u->id === $employee->user?->id ? route('profile.edit') : route('team.index'), 'gd-calendar'));
        }
        if ($data['decision'] === 'terminate') {
            foreach (User::whereHas('roles', fn ($q) => $q->whereIn('name', ['hr_manager', 'hr_admin']))->get() as $u) {
                $u->notify(new GenericNotification(__('Clearance dimulai'), $msg, route('hr.offboarding.show', $employee), 'gd-check-box'));
            }
        }

        return redirect($data['decision'] === 'terminate' ? route('hr.offboarding.show', $employee) : route('hr.workspace'))
            ->with('status', $msg . ($letter ? ' ' . __('Surat :n diterbitkan.', ['n' => $letter->letter_number]) : ''));
    }
}
