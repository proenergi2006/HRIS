<?php

namespace App\Http\Controllers\Recruitment;

use App\Http\Controllers\Controller;
use App\Models\EmployeeDocument;
use App\Models\EmployeeFollowupForm;
use App\Models\Master\Bank;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Form lanjutan (publik, ber-token) — dikirim HR ke kandidat yang sudah diterima & dikonversi
 * jadi karyawan: lengkapi data (KTP, rekening, BPJS, alamat) dan upload dokumen pendukung.
 */
class PublicFollowupController extends Controller
{
    /** slot upload: field => [doc_type di EmployeeDocument, judul, wajib?] */
    private const DOCS = [
        'doc_ktp'      => ['KTP', 'KTP', true],
        'doc_kk'       => ['KK', 'Kartu Keluarga', false],
        'doc_npwp'     => ['NPWP', 'NPWP', false],
        'doc_ijazah'   => ['Ijazah', 'Ijazah Terakhir', false],
        'doc_cv'       => ['CV', 'CV / Resume', false],
        'doc_bank'     => ['Bank Rekening', 'Buku Tabungan / Rekening Bank', false],
        'doc_bpjs_kes' => ['BPJS Kesehatan', 'Kartu BPJS Kesehatan', false],
        'doc_bpjs_tk'  => ['BPJS TK', 'Kartu BPJS Ketenagakerjaan', false],
        'doc_sim'      => ['SIM', 'SIM', false],
        'doc_skck'     => ['Lainnya', 'SKCK', false],
    ];

    private function resolve(string $token): ?EmployeeFollowupForm
    {
        return EmployeeFollowupForm::with('employee.bankAccounts', 'employee.nssf')->where('token', $token)->first();
    }

    public function show(string $token)
    {
        $form = $this->resolve($token);

        if (! $form || $form->isExpired() || $form->isSubmitted()) {
            return view('recruitment.public.followup-closed', [
                'reason' => ! $form ? 'invalid' : ($form->isSubmitted() ? 'submitted' : 'expired'),
            ]);
        }

        return view('recruitment.public.followup', [
            'form'     => $form,
            'employee' => $form->employee,
            'banks'    => Bank::where('is_active', true)->orderBy('name')->get(),
            'docs'     => self::DOCS,
        ]);
    }

    public function store(Request $request, string $token)
    {
        $form = $this->resolve($token);
        abort_if(! $form || $form->isExpired() || $form->isSubmitted(), 404);

        $employee = $form->employee;

        foreach (['ktp_number', 'npwp_number', 'bank_account_number'] as $f) {
            if ($request->filled($f)) {
                $request->merge([$f => preg_replace('/\D/', '', (string) $request->input($f))]);
            }
        }

        $rules = [
            'ktp_number'             => 'required|digits:16',
            'npwp_number'            => 'nullable|string|max:30',
            'sim_number'             => 'nullable|string|max:30',
            'ktp_address'            => 'required|string|max:255',
            'ktp_city'               => 'required|string|max:100',
            'domicile_address'       => 'nullable|string|max:255',
            'domicile_city'          => 'nullable|string|max:100',
            'bank_id'                => 'nullable|exists:banks,id',
            'bank_account_number'    => 'nullable|string|max:40',
            'bank_account_holder'    => 'nullable|string|max:150',
            'bpjs_health_number'     => 'nullable|string|max:50',
            'bpjs_employment_number' => 'nullable|string|max:50',
            'photo'                  => 'nullable|image|mimes:jpg,jpeg,png|max:3072',
            'declaration'            => 'accepted',
        ];
        foreach (self::DOCS as $field => [, , $required]) {
            $rules[$field] = ($required ? 'required' : 'nullable') . '|file|mimes:pdf,jpg,jpeg,png|max:5120';
        }

        $data = $request->validate($rules, [
            'ktp_number.digits'    => 'No. KTP harus 16 digit.',
            'doc_ktp.required'     => 'Foto/scan KTP wajib diunggah.',
            'declaration.accepted' => 'Anda harus menyatakan bahwa data yang diisi benar.',
        ]);

        DB::transaction(function () use ($request, $data, $employee, $form) {
            $update = collect($data)->only([
                'ktp_number', 'npwp_number', 'sim_number', 'ktp_address', 'ktp_city', 'domicile_address', 'domicile_city',
            ])->filter(fn ($v) => $v !== null && $v !== '')->all();

            if ($request->hasFile('photo')) {
                $update['photo'] = $request->file('photo')->store('employee-photos', 'local');
            }
            $employee->update($update);

            if (! empty($data['bank_id']) && ! empty($data['bank_account_number'])) {
                $account = $employee->bankAccounts()->where('is_primary', true)->first();
                $values  = [
                    'bank_id'             => $data['bank_id'],
                    'account_number'      => $data['bank_account_number'],
                    'account_holder_name' => ($data['bank_account_holder'] ?? null) ?: $employee->name,
                    'is_active'           => true,
                ];
                $account ? $account->update($values) : $employee->bankAccounts()->create($values + ['is_primary' => true]);
            }

            if (! empty($data['bpjs_health_number']) || ! empty($data['bpjs_employment_number'])) {
                $employee->nssf()->updateOrCreate([], array_filter([
                    'health_registered'     => ! empty($data['bpjs_health_number']) ?: null,
                    'health_number'         => $data['bpjs_health_number'] ?? null,
                    'employment_registered' => ! empty($data['bpjs_employment_number']) ?: null,
                    'employment_number'     => $data['bpjs_employment_number'] ?? null,
                ], fn ($v) => $v !== null));
            }

            foreach (self::DOCS as $field => [$type, $title]) {
                if (! $request->hasFile($field)) {
                    continue;
                }
                $file = $request->file($field);
                $employee->documents()->create([
                    'doc_type'      => $type,
                    'group'         => EmployeeDocument::$docGroups[$type] ?? 'lainnya',
                    'title'         => $title,
                    'file_path'     => $file->store('employee-documents/' . $employee->id, 'local'),
                    'original_name' => $file->getClientOriginalName(),
                    'notes'         => 'Diunggah karyawan lewat form lanjutan.',
                ]);
            }

            $form->update(['submitted_at' => now()]);
        });

        return redirect()->route('lengkapi.success', $token);
    }

    public function success(string $token)
    {
        $form = $this->resolve($token);
        abort_unless($form && $form->isSubmitted(), 404);

        return view('recruitment.public.followup-closed', ['reason' => 'done']);
    }
}
