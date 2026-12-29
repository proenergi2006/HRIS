<?php

namespace App\Http\Controllers\Reimbursement;

use App\Http\Controllers\Controller;
use App\Mail\ReimbursementSubmittedMail;
use App\Models\Reimbursement\ReimbursementAttachment;
use App\Models\Reimbursement\ReimbursementBalance;
use App\Models\Reimbursement\ReimbursementItem;
use App\Models\Reimbursement\ReimbursementRequest;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Support\ActingEmployee;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class ReimbursementController extends Controller
{
    public function __construct(private ApprovalEngine $engine) {}

    private function itemRules(): array
    {
        $today = \Carbon\Carbon::today()->format('Y-m-d');
        $rules = [
            'items'                  => 'required|array|min:1',
            'items.*.patient_name'   => 'required|string|max:100',
            'items.*.treatment_date' => 'required|date|before_or_equal:' . $today,
            'items.*.institution'    => 'required|string|max:150',
            'items.*.diagnose'       => 'nullable|string|max:200',
        ];
        foreach (array_keys(ReimbursementItem::AMOUNT_FIELDS) as $field) {
            $rules["items.*.{$field}"] = 'nullable|integer|min:0';
        }
        return $rules;
    }

    private function baseRules(): array
    {
        return array_merge([
            'request_date'   => 'required|date|before_or_equal:' . \Carbon\Carbon::today()->format('Y-m-d'),
            'medical_for'    => 'required|in:employee,spouse,child_1,child_2,child_3',
            'marital_status' => 'required|in:single,married',
            'notes'          => 'nullable|string|max:1000',
            'attachments'    => 'nullable|array',
            'attachments.*'  => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ], $this->itemRules());
    }

    private function checkDateRule(array $validated): ?array
    {
        $requestDate = \Carbon\Carbon::parse($validated['request_date']);
        foreach ($validated['items'] as $i => $item) {
            $treatDate = \Carbon\Carbon::parse($item['treatment_date']);
            if ($treatDate->diffInDays($requestDate, false) > 30) {
                return ["items.{$i}.treatment_date" => 'Tanggal berobat melebihi 1 bulan dari tanggal pengajuan.'];
            }
        }
        return null;
    }

    public function index()
    {
        $user     = auth()->user();
        $balance  = ReimbursementBalance::forUser($user->id);
        $requests = ReimbursementRequest::where('user_id', $user->id)
            ->latest('request_date')->paginate(15)->withQueryString();

        return view('reimbursement.index', compact('balance', 'requests'));
    }

    private const ACT_PERMISSION = 'reimbursement-admin.edit';

    /** Pemilik pengajuan, atau admin HR yang boleh mengajukan atas nama karyawan. */
    private function mayManage(ReimbursementRequest $reimbursement): bool
    {
        return $reimbursement->user_id === auth()->id()
            || ActingEmployee::canActForOthers(auth()->user(), self::ACT_PERMISSION);
    }

    /** Karyawan target pengajuan (diri sendiri, atau karyawan lain bila admin HR memilih). */
    private function targetEmployee(Request $request)
    {
        $employee = ActingEmployee::resolve($request, self::ACT_PERMISSION);
        abort_if($request->filled('on_behalf_employee_id') && $employee && ! $employee->user_id, 422,
            __('Karyawan ini belum punya akun pengguna, sehingga tidak bisa dibuatkan reimbursement.'));

        return $employee;
    }

    public function create(Request $request)
    {
        $employee       = $this->targetEmployee($request);
        $targetUserId   = $employee?->user_id ?? auth()->id();
        $balance        = ReimbursementBalance::forUser($targetUserId);
        $patientOptions = $this->patientOptions($employee);
        $onBehalfOptions = ActingEmployee::options(auth()->user(), self::ACT_PERMISSION);
        $onBehalfId     = $request->filled('on_behalf_employee_id') ? $employee?->id : null;

        return view('reimbursement.create', compact('balance', 'patientOptions', 'onBehalfOptions', 'onBehalfId'));
    }

    public function store(Request $request)
    {
        $employee  = $this->targetEmployee($request);
        $validated = $request->validate($this->baseRules());

        if ($errors = $this->checkDateRule($validated)) {
            return back()->withInput()->withErrors($errors);
        }

        $reimb = ReimbursementRequest::create([
            'user_id'        => $request->filled('on_behalf_employee_id') ? $employee?->user_id : auth()->id(),
            'request_number' => ReimbursementRequest::generateNumber(),
            'request_date'   => $validated['request_date'],
            'medical_for'    => $validated['medical_for'],
            'marital_status' => $validated['marital_status'],
            'notes'          => $validated['notes'] ?? null,
            'status'         => 'draft',
        ]);

        $this->syncItems($reimb, $validated['items']);
        $reimb->recalculateTotal();
        $this->handleAttachments($reimb, $request);

        return redirect()->route('reimbursement.show', $reimb)
            ->with('status', __('Pengajuan berhasil disimpan sebagai draft.'));
    }

    public function show(ReimbursementRequest $reimbursement)
    {
        abort_unless($this->mayManage($reimbursement), 403);
        $reimbursement->load(['items', 'attachments', 'approver', 'approvalRequest.steps.approver', 'approvalRequest.steps.actedBy']);
        $balance = ReimbursementBalance::forUser($reimbursement->user_id, $reimbursement->request_date->year);
        return view('reimbursement.show', compact('reimbursement', 'balance'));
    }

    public function edit(ReimbursementRequest $reimbursement)
    {
        abort_unless($this->mayManage($reimbursement), 403);
        abort_unless($reimbursement->isDraft(), 403);
        $reimbursement->load(['items', 'attachments']);
        $balance = ReimbursementBalance::forUser($reimbursement->user_id);
        $patientOptions = $this->patientOptions(\App\Models\User::find($reimbursement->user_id)?->employee);
        return view('reimbursement.edit', compact('reimbursement', 'balance', 'patientOptions'));
    }

    /**
     * Pilihan "Nama Pasien" untuk baris klaim: karyawan sendiri + anggota
     * keluarga (istri/anak) yang terdaftar di Data Karyawan — bukan isian bebas,
     * supaya nama selalu konsisten dengan data yang dikelola HR.
     */
    private function patientOptions($employee = null): array
    {
        $employee ??= auth()->user()->employee;
        if (! $employee) {
            return [['name' => auth()->user()->name, 'label' => auth()->user()->name . ' (Diri Sendiri)']];
        }

        $options = [['name' => $employee->name, 'label' => $employee->name . ' (Diri Sendiri)']];

        // Hanya tanggungan (pasangan & anak) — ayah/ibu/saudara dari form lamaran bukan penerima manfaat.
        foreach ($employee->familyMembers->whereIn('relation', ['spouse', 'child']) as $fm) {
            $relLabel = \App\Models\EmployeeFamilyMember::$relationLabels[$fm->relation] ?? $fm->relation;
            $options[] = ['name' => $fm->name, 'label' => $fm->name . ' (' . $relLabel . ')'];
        }

        return $options;
    }

    public function update(Request $request, ReimbursementRequest $reimbursement)
    {
        abort_unless($this->mayManage($reimbursement), 403);
        abort_unless($reimbursement->isDraft(), 403);

        $validated = $request->validate($this->baseRules());

        if ($errors = $this->checkDateRule($validated)) {
            return back()->withInput()->withErrors($errors);
        }

        $reimbursement->update([
            'request_date'   => $validated['request_date'],
            'medical_for'    => $validated['medical_for'],
            'marital_status' => $validated['marital_status'],
            'notes'          => $validated['notes'] ?? null,
        ]);

        $reimbursement->items()->delete();
        $this->syncItems($reimbursement, $validated['items']);
        $reimbursement->recalculateTotal();
        $this->handleAttachments($reimbursement, $request);

        return redirect()->route('reimbursement.show', $reimbursement)
            ->with('status', __('Pengajuan berhasil diperbarui.'));
    }

    public function submit(ReimbursementRequest $reimbursement)
    {
        abort_unless($this->mayManage($reimbursement), 403);
        abort_unless($reimbursement->isDraft(), 403);
        abort_if($reimbursement->items()->count() === 0, 422, __('Tambahkan minimal 1 item sebelum submit.'));

        $balance = ReimbursementBalance::forUser($reimbursement->user_id, $reimbursement->request_date->year);
        if ($balance && $reimbursement->total_claim > $balance->remaining_balance) {
            return back()->with('error',
                __('Total klaim (Rp :number_format) melebihi sisa saldo (Rp :number_format2).', ['number_format' => number_format($reimbursement->total_claim, 0, ',', '.'), 'number_format2' => number_format($balance->remaining_balance, 0, ',', '.')]));
        }

        $reimbursement->update(['status' => 'pending']);

        // Jalankan lewat Approval Engine — alur diambil dari workflow
        // "Reimbursement" yang dikonfigurasi HR per perusahaan.
        $this->engine->start($reimbursement);
        $reimbursement->refresh();
        if ($reimbursement->approvalRequest?->status === 'approved' && ! $reimbursement->isApproved()) {
            $reimbursement->forceFill(['status' => 'approved'])->save();
        }

        return redirect()->route('reimbursement.show', $reimbursement)
            ->with('status', __('Pengajuan disubmit. Menunggu persetujuan.'));
    }

    /** Batalkan pengajuan yang masih menunggu persetujuan. */
    public function cancel(ReimbursementRequest $reimbursement)
    {
        abort_unless($reimbursement->user_id === auth()->id() || auth()->user()->hasRole('admin'), 403);
        abort_unless($reimbursement->isPending(), 422);

        if ($reimbursement->approvalRequest) {
            $this->engine->cancel($reimbursement->approvalRequest);
        }
        $reimbursement->forceFill(['status' => 'cancelled'])->save();

        return back()->with('status', __('Pengajuan dibatalkan.'));
    }

    public function pdf(ReimbursementRequest $reimbursement)
    {
        abort_unless($reimbursement->user_id === auth()->id() || auth()->user()->hasRole('admin'), 403);
        $reimbursement->load(['items', 'user', 'approver']);
        $pdf = Pdf::loadView('reimbursement.pdf', compact('reimbursement'))->setPaper('a4', 'landscape');
        $filename = 'reimbursement-' . str_replace('/', '-', $reimbursement->request_number) . '.pdf';
        return $pdf->download($filename);
    }

    public function attachment(ReimbursementRequest $reimbursement, ReimbursementAttachment $attachment)
    {
        abort_unless($reimbursement->user_id === auth()->id() || auth()->user()->hasRole('admin'), 403);
        abort_unless($attachment->reimbursement_request_id === $reimbursement->id, 404);
        return Storage::disk('local')->response($attachment->file_path, $attachment->file_name);
    }

    public function destroyAttachment(ReimbursementRequest $reimbursement, ReimbursementAttachment $attachment)
    {
        abort_unless($this->mayManage($reimbursement), 403);
        abort_unless($reimbursement->isDraft(), 403);
        abort_unless($attachment->reimbursement_request_id === $reimbursement->id, 404);

        Storage::disk('local')->delete($attachment->file_path);
        $attachment->delete();

        return back()->with('status', __('Lampiran berhasil dihapus.'));
    }

    // ── helpers ─────────────────────────────────────────────────────────────

    private function syncItems(ReimbursementRequest $reimb, array $items): void
    {
        foreach ($items as $itemData) {
            $amountData = [];
            foreach (array_keys(ReimbursementItem::AMOUNT_FIELDS) as $field) {
                $amountData[$field] = (int) ($itemData[$field] ?? 0);
            }

            ReimbursementItem::create(array_merge([
                'reimbursement_request_id' => $reimb->id,
                'patient_name'   => $itemData['patient_name'],
                'treatment_date' => $itemData['treatment_date'],
                'institution'    => $itemData['institution'],
                'diagnose'       => $itemData['diagnose'] ?? null,
                'total_claim'    => array_sum($amountData),
            ], $amountData));
        }
    }

    private function handleAttachments(ReimbursementRequest $reimb, Request $request): void
    {
        if (! $request->hasFile('attachments')) return;

        foreach ($request->file('attachments') as $docType => $file) {
            if (! $file || ! $file->isValid()) continue;

            // Replace existing attachment of same type
            $existing = $reimb->attachments()->where('doc_type', $docType)->first();
            if ($existing) {
                Storage::disk('local')->delete($existing->file_path);
                $existing->delete();
            }

            $path = $file->store("reimbursement/{$reimb->id}", 'local');
            ReimbursementAttachment::create([
                'reimbursement_request_id' => $reimb->id,
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'doc_type'  => $docType,
            ]);
        }
    }
}
