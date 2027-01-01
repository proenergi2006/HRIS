<?php

namespace App\Http\Controllers\Appraisal;

use App\Http\Controllers\Controller;
use App\Models\LetterRequest;
use App\Models\EmployeeLetter;
use App\Models\LetterTemplate;
use App\Notifications\GenericNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Self-service permintaan surat (Fase 2 HRD) — lightweight, HR-managed langsung
 * (tanpa Approval Engine). Karyawan mengajukan; HR memproses lewat form terbitkan
 * surat existing (EmployeeLetterController), prefilled dari request ini.
 */
class LetterRequestController extends Controller
{
    public function index(Request $request)
    {
        $isHr = $request->user()->can('employee-master.edit');

        $query = LetterRequest::with(['employee', 'requestedBy', 'issuedLetter']);
        if (! $isHr) {
            $employee = $request->user()->employee;
            abort_unless($employee, 403, __('Akun Anda belum terhubung ke data karyawan.'));
            $query->where('employee_id', $employee->id);
        }

        $requests = $query->latest()->get();

        return view('appraisal.employee.letter-request.index', compact('requests', 'isHr'));
    }

    public function create(Request $request)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, __('Akun Anda belum terhubung ke data karyawan.'));

        $templates = LetterTemplate::where('is_active', true)->where('self_service', true)
            ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $employee->company_id))
            ->orderBy('title')->get();

        return view('appraisal.employee.letter-request.form', compact('employee', 'templates'));
    }

    public function store(Request $request)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, __('Akun Anda belum terhubung ke data karyawan.'));

        $data = $request->validate([
            'letter_template_id' => 'required|exists:letter_templates,id',
            'purpose'             => 'required|in:' . implode(',', array_keys(LetterRequest::$purposeLabels)),
            'notes'               => 'nullable|string|max:1000',
        ]);
        $data['employee_id']          = $employee->id;
        $data['requested_by_user_id'] = $request->user()->id;
        $data['status']               = 'pending';

        LetterRequest::create($data);

        return redirect()->route('appraisal.letter-requests.index')
            ->with('status', __('Permintaan surat dikirim ke HR.'));
    }

    public function cancel(Request $request, LetterRequest $letterRequest)
    {
        $this->authorizeOwn($request, $letterRequest);
        abort_unless($letterRequest->status === 'pending', 422);

        $letterRequest->update(['status' => 'cancelled']);

        return back()->with('status', __('Permintaan surat dibatalkan.'));
    }

    /** HR: arahkan ke form terbitkan surat, prefilled dari request. */
    public function process(Request $request, LetterRequest $letterRequest)
    {
        abort_unless($request->user()->can('employee-master.edit'), 403);
        abort_unless($letterRequest->status === 'pending', 422);

        return redirect()->route('appraisal.employee-letters.create', [
            'employee_id'         => $letterRequest->employee_id,
            'letter_template_id'  => $letterRequest->letter_template_id,
            'letter_request_id'   => $letterRequest->id,
        ]);
    }

    /** HR: terbitkan otomatis — isi template dari data karyawan, beri nomor, tandai selesai, kabari pemohon. */
    public function issue(Request $request, LetterRequest $letterRequest)
    {
        abort_unless($request->user()->can('employee-master.edit'), 403);
        abort_unless($letterRequest->status === 'pending', 422);

        $letterRequest->load(['employee.company', 'employee.position', 'employee.department', 'employee.level', 'employee.user', 'template']);
        $employee = $letterRequest->employee;
        $tpl = $letterRequest->template;
        abort_unless($employee && $tpl, 422, __('Template surat tidak ditemukan.'));

        $ctl = app(EmployeeLetterController::class);
        $letter = DB::transaction(function () use ($ctl, $employee, $tpl, $request, $letterRequest) {
            $letter = EmployeeLetter::create([
                'employee_id'        => $employee->id,
                'letter_template_id' => $tpl->id,
                'letter_number'      => $ctl->generateNumber($employee),
                'category'           => $tpl->category,
                'title'              => $tpl->title,
                'body'               => $ctl->merge($tpl->body, $employee),
                'issued_date'        => today(),
                'issued_by_user_id'  => $request->user()->id,
            ]);
            $letterRequest->update([
                'status' => 'processed', 'employee_letter_id' => $letter->id,
                'handled_by_user_id' => $request->user()->id, 'handled_at' => now(),
            ]);

            return $letter;
        });

        $employee->user?->notify(new GenericNotification(__('Surat Anda sudah terbit'), $letter->title, route('appraisal.letter-requests.download', $letterRequest), 'gd-receipt'));

        return back()->with('status', __('Surat :n diterbitkan dan pemohon sudah dikabari.', ['n' => $letter->letter_number]));
    }

    /** Unduh PDF surat yang sudah terbit — pemohon sendiri atau HR. */
    public function download(Request $request, LetterRequest $letterRequest)
    {
        $this->authorizeOwn($request, $letterRequest);
        abort_unless($letterRequest->status === 'processed' && $letterRequest->issuedLetter, 404);

        $letter = $letterRequest->issuedLetter->load(['employee.company']);
        $pdf = Pdf::loadView('appraisal.employee.letter.pdf', ['letter' => $letter]);

        return $pdf->download('surat-' . str_replace(['/', '\\'], '-', $letter->letter_number) . '.pdf');
    }

    public function reject(Request $request, LetterRequest $letterRequest)
    {
        abort_unless($request->user()->can('employee-master.edit'), 403);
        abort_unless($letterRequest->status === 'pending', 422);

        $data = $request->validate(['rejection_note' => 'nullable|string|max:255']);

        $letterRequest->update([
            'status'          => 'rejected',
            'rejection_note'  => $data['rejection_note'] ?? null,
            'handled_by_user_id' => $request->user()->id,
            'handled_at'      => now(),
        ]);

        $letterRequest->loadMissing('employee.user');
        $letterRequest->employee?->user?->notify(new GenericNotification(
            __('Permintaan surat ditolak'), ($letterRequest->template?->title ?? __('Surat')) . ($data['rejection_note'] ? ': ' . $data['rejection_note'] : ''), route('appraisal.letter-requests.index'), 'gd-receipt'
        ));

        return back()->with('status', __('Permintaan surat ditolak.'));
    }

    private function authorizeOwn(Request $request, LetterRequest $letterRequest): void
    {
        if ($request->user()->can('employee-master.edit')) {
            return;
        }
        abort_unless($letterRequest->employee_id === $request->user()->employee?->id, 403);
    }
}
