<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\AttendanceAutoFill;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AttendanceAutoFillController extends Controller
{
    public function index(Request $request)
    {
        $companies = Company::where('is_active', true)->orderBy('name')->get();
        $in = [
            'company_id' => $request->filled('company_id') ? (int) $request->company_id : null,
            'from' => $request->input('from', now()->startOfMonth()->toDateString()),
            'to'   => $request->input('to', now()->subDay()->toDateString()),
        ];

        return view('hr.attendance.autofill', ['companies' => $companies, 'in' => $in, 'preview' => session('autofill_preview')]);
    }

    public function run(Request $request, AttendanceAutoFill $svc)
    {
        $data = $request->validate([
            'company_id' => 'nullable|exists:companies,id', 'from' => 'required|date', 'to' => 'required|date|after_or_equal:from',
            'action' => 'required|in:preview,run,clear',
        ]);
        $from = Carbon::parse($data['from']); $to = Carbon::parse($data['to']);
        abort_if($from->diffInDays($to) > 62, 422, __('Rentang maksimal 62 hari.'));
        $co = $data['company_id'] ?? null;
        $q = ['company_id' => $co, 'from' => $data['from'], 'to' => $data['to']];

        if ($data['action'] === 'clear') {
            $n = $svc->clearAutoAlpha($from, $to, $co);

            return redirect()->route('hr.attendance.autofill', $q)->with('success', __(':n alpha otomatis ditarik kembali.', ['n' => $n]));
        }

        $dry = $data['action'] === 'preview';
        $leave = $svc->syncApprovedLeaves($from, $to, $co, $dry);
        $alpha = $svc->fillAlpha($from, $to, $co, $dry);
        $summary = ['dry' => $dry, 'leave' => $leave, 'alpha' => $alpha['created'], 'skipped' => $alpha['skipped_no_data'], 'days' => $alpha['days']];

        return redirect()->route('hr.attendance.autofill', $q)->with('autofill_preview', $summary)
            ->with('success', $dry ? __('Pratinjau selesai — belum ada data yang diubah.') : __('Absensi diisi: cuti :l hari, alpha :a.', ['l' => $leave, 'a' => $alpha['created']]));
    }
}
