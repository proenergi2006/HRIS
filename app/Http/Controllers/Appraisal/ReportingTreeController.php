<?php

namespace App\Http\Controllers\Appraisal;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Employee;
use Illuminate\Http\Request;

/** Bagan pelaporan atasan → bawahan langsung (berdasar employees.manager_id). */
class ReportingTreeController extends Controller
{
    public function index(Request $request)
    {
        $companies = Company::where('is_active', true)->orderBy('name')->get();
        $companyId = $request->filled('company') ? (int) $request->company : null;
        if ($companyId && ! $companies->contains('id', $companyId)) {
            $companyId = null;
        }

        $employees = Employee::query()->where('is_active', true)
            ->when($companyId, fn ($q, $c) => $q->where('company_id', $c))
            ->with(['position:id,name', 'department:id,name', 'company:id,name'])
            ->orderBy('name')->get();

        $byId = $employees->keyBy('id');
        $children = $employees->groupBy(fn ($e) => $byId->has($e->manager_id) && $e->manager_id !== $e->id ? $e->manager_id : 0);

        $seen = [];
        $build = function ($e) use (&$build, $children, &$seen) {
            $seen[$e->id] = true;
            $kids = ($children[$e->id] ?? collect())->reject(fn ($k) => isset($seen[$k->id]))->map(fn ($k) => $build($k))->values();

            return ['e' => $e, 'kids' => $kids, 'total' => $kids->sum(fn ($k) => 1 + $k['total'])];
        };
        $roots = ($children[0] ?? collect())->map(fn ($r) => $build($r))->values();

        // Karyawan yang terjebak siklus manager_id (tidak terjangkau dari akar) — tampilkan sebagai akar tambahan.
        foreach ($employees as $e) {
            if (! isset($seen[$e->id])) {
                $roots->push($build($e));
            }
        }

        $roots = $roots->sortByDesc('total')->values();
        $canOpen = $request->user()->can('employee-master.view');

        return view('appraisal.reporting-tree.index', [
            'roots' => $roots, 'companies' => $companies, 'companyId' => $companyId,
            'headcount' => $employees->count(), 'noManager' => ($children[0] ?? collect())->count(), 'canOpen' => $canOpen,
        ]);
    }
}
