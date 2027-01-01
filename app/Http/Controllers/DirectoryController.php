<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Employee;
use Illuminate\Http\Request;

/** Direktori karyawan untuk semua pengguna login: data kerja saja. Kontak pribadi hanya untuk yang berhak (atau diri sendiri). */
class DirectoryController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $companyId = $request->filled('company') ? (int) $request->company : null;
        $like = '%' . addcslashes($q, '%_\\') . '%';

        $employees = Employee::query()->where('is_active', true)
            ->with(['position:id,name', 'department:id,name', 'company:id,name'])
            ->when($companyId, fn ($w, $c) => $w->where('company_id', $c))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', $like)->orWhere('nip', 'like', $like)
                ->orWhereHas('position', fn ($p) => $p->where('name', 'like', $like))
                ->orWhereHas('department', fn ($d) => $d->where('name', 'like', $like))
                ->orWhereHas('skills', fn ($k) => $k->where('name', 'like', $like))))
            ->orderBy('name')->paginate(24)->withQueryString();

        return view('directory.index', [
            'employees' => $employees, 'q' => $q, 'companyId' => $companyId,
            'companies' => Company::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, Employee $employee)
    {
        abort_unless($employee->is_active, 404);
        $employee->load(['position:id,name', 'department:id,name', 'company:id,name', 'manager:id,name,position_id', 'manager.position:id,name']);

        $peers = Employee::where('is_active', true)->where('id', '!=', $employee->id)
            ->when($employee->department_id, fn ($w, $d) => $w->where('department_id', $d), fn ($w) => $w->whereRaw('1 = 0'))
            ->orderBy('name')->limit(12)->get(['id', 'name', 'photo']);
        $reports = Employee::where('is_active', true)->where('manager_id', $employee->id)->orderBy('name')->get(['id', 'name', 'photo', 'position_id']);

        return view('directory.show', [
            'e' => $employee, 'peers' => $peers, 'reports' => $reports,
            'tenure' => $this->tenure($employee), 'showContacts' => $this->canSeeContacts($request, $employee),
        ]);
    }

    public function vcard(Request $request, Employee $employee)
    {
        abort_unless($employee->is_active, 404);
        $text = $this->buildVcard($request, $employee);
        $file = preg_replace('/[^A-Za-z0-9_-]+/', '_', $employee->name) ?: 'kontak';

        return response($text, 200, [
            'Content-Type' => 'text/vcard; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $file . '.vcf"',
        ]);
    }

    /** Kode QR berisi vCard (terbaca offline oleh kamera HP). SVG — tidak butuh ekstensi gambar. */
    public function qr(Request $request, Employee $employee)
    {
        abort_unless($employee->is_active, 404);
        $svg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(240)->margin(1)->errorCorrection('M')
            ->generate($this->buildVcard($request, $employee));

        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, max-age=300']);
    }

    private function buildVcard(Request $request, Employee $employee): string
    {
        $employee->load(['position:id,name', 'company:id,name']);
        $esc = fn ($v) => str_replace([',', ';', "\n"], ['\,', '\;', ' '], (string) $v);

        $lines = ['BEGIN:VCARD', 'VERSION:3.0', 'FN:' . $esc($employee->name), 'N:' . $esc($employee->name) . ';;;;'];
        if ($employee->company) {
            $lines[] = 'ORG:' . $esc($employee->company->name);
        }
        if ($employee->position) {
            $lines[] = 'TITLE:' . $esc($employee->position->name);
        }
        if ($this->canSeeContacts($request, $employee)) {
            if ($employee->email) {
                $lines[] = 'EMAIL;TYPE=WORK:' . $esc($employee->email);
            }
            if ($employee->phone) {
                $lines[] = 'TEL;TYPE=CELL:' . $esc($employee->phone);
            }
            if ($employee->office_phone) {
                $lines[] = 'TEL;TYPE=WORK:' . $esc($employee->office_phone);
            }
        }
        $lines[] = 'END:VCARD';

        return implode("\r\n", $lines) . "\r\n";
    }

    private function canSeeContacts(Request $request, Employee $employee): bool
    {
        $u = $request->user();

        return $u->can('employee-master.view') || ($u->employee && $u->employee->id === $employee->id);
    }

    private function tenure(Employee $e): ?string
    {
        if (! $e->start_date) {
            return null;
        }
        $diff = $e->start_date->diff(now());
        $parts = [];
        if ($diff->y) {
            $parts[] = __(':n tahun', ['n' => $diff->y]);
        }
        if ($diff->m) {
            $parts[] = __(':n bulan', ['n' => $diff->m]);
        }

        return $parts ? implode(' ', $parts) : __('Kurang dari 1 bulan');
    }
}
