<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeCertification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Sertifikasi & lisensi (K3, profesi, MCU…) dengan masa berlaku dan pengingat sebelum kedaluwarsa. */
class CertificationController extends Controller
{
    private function isHr(Request $r): bool
    {
        return (bool) $r->user()->can('employee-master.edit');
    }

    private function rules(): array
    {
        return [
            'category'      => 'required|in:' . implode(',', array_keys(EmployeeCertification::$categories)),
            'name'          => 'required|string|max:160',
            'issuer'        => 'nullable|string|max:160',
            'credential_no' => 'nullable|string|max:100',
            'issued_at'     => 'nullable|date',
            'expires_at'    => 'nullable|date|after_or_equal:issued_at',
            'file'          => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096',
        ];
    }

    /** Sertifikasi saya. */
    public function mine(Request $request)
    {
        $me = $request->user()->employee;
        abort_unless($me, 403, __('Akun Anda belum terhubung ke data karyawan.'));

        $certs = EmployeeCertification::where('employee_id', $me->id)->orderByRaw('expires_at is null')->orderBy('expires_at')->get();

        return view('certifications.mine', ['certs' => $certs, 'categories' => EmployeeCertification::$categories, 'isHr' => $this->isHr($request)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + ['employee_id' => 'nullable|exists:employees,id']);

        // HR boleh menambah untuk karyawan lain; selain itu hanya untuk diri sendiri.
        $employeeId = ($this->isHr($request) && ! empty($data['employee_id'])) ? (int) $data['employee_id'] : $request->user()->employee?->id;
        abort_unless($employeeId, 403);

        $file = $request->file('file');
        unset($data['file'], $data['employee_id']);
        $cert = new EmployeeCertification($data);
        $cert->employee_id = $employeeId;
        $cert->created_by_user_id = $request->user()->id;
        if ($file) {
            $cert->file_path = $file->store('certifications/' . $employeeId, 'local');
            $cert->file_name = $file->getClientOriginalName();
        }
        $cert->save();

        return back()->with('status', __('Sertifikasi disimpan.'));
    }

    public function update(Request $request, EmployeeCertification $cert)
    {
        $this->authorizeCert($request, $cert);
        $data = $request->validate($this->rules());
        $file = $request->file('file');
        unset($data['file']);
        $cert->fill($data);
        if ($file) {
            if ($cert->file_path) {
                Storage::disk('local')->delete($cert->file_path);
            }
            $cert->file_path = $file->store('certifications/' . $cert->employee_id, 'local');
            $cert->file_name = $file->getClientOriginalName();
        }
        $cert->save();

        return back()->with('status', __('Sertifikasi diperbarui.'));
    }

    public function destroy(Request $request, EmployeeCertification $cert)
    {
        $this->authorizeCert($request, $cert);
        if ($cert->file_path) {
            Storage::disk('local')->delete($cert->file_path);
        }
        $cert->delete();

        return back()->with('status', __('Sertifikasi dihapus.'));
    }

    public function download(Request $request, EmployeeCertification $cert)
    {
        $this->authorizeCert($request, $cert);
        abort_unless($cert->file_path && Storage::disk('local')->exists($cert->file_path), 404);

        return Storage::disk('local')->download($cert->file_path, $cert->file_name ?: basename($cert->file_path));
    }

    /** Ikhtisar HR: semua sertifikasi, filter status/kategori/PT. */
    public function overview(Request $request)
    {
        abort_unless($request->user()->can('employee-master.view'), 403);

        $state = $request->query('status', 'attention');
        $q = trim((string) $request->query('q', ''));

        $query = EmployeeCertification::with('employee:id,name,company_id,is_active')
            ->whereHas('employee', fn ($e) => $e->where('is_active', true)
                ->when($request->filled('company'), fn ($x) => $x->where('company_id', (int) $request->company))
                ->when($q !== '', fn ($x) => $x->where('name', 'like', "%{$q}%")))
            ->when($request->filled('kategori'), fn ($x) => $x->where('category', $request->kategori))
            ->when($state === 'attention', fn ($x) => $x->attention())
            ->when($state === 'expired', fn ($x) => $x->whereNotNull('expires_at')->whereDate('expires_at', '<', today()))
            ->when($state === 'valid', fn ($x) => $x->where(fn ($w) => $w->whereNull('expires_at')->orWhereDate('expires_at', '>', today()->addDays(60))))
            ->orderByRaw('expires_at is null')->orderBy('expires_at');

        $base = EmployeeCertification::whereHas('employee', fn ($e) => $e->where('is_active', true));
        $stats = [
            'total'    => (clone $base)->count(),
            'expiring' => (clone $base)->whereDate('expires_at', '>=', today())->whereDate('expires_at', '<=', today()->addDays(60))->count(),
            'expired'  => (clone $base)->whereNotNull('expires_at')->whereDate('expires_at', '<', today())->count(),
        ];

        return view('certifications.overview', [
            'certs' => $query->get(), 'stats' => $stats, 'state' => $state, 'q' => $q,
            'kategori' => $request->query('kategori'), 'categories' => EmployeeCertification::$categories,
            'canEdit' => $this->isHr($request),
            'employees' => $this->isHr($request) ? Employee::where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    private function authorizeCert(Request $r, EmployeeCertification $cert): void
    {
        abort_unless($this->isHr($r) || $cert->employee_id === $r->user()->employee?->id, 403);
    }
}
