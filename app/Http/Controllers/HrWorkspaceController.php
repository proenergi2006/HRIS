<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Employee;
use App\Services\DataQuality;
use App\Services\HrWorkspace;
use Illuminate\Http\Request;

/** Pusat Kerja HR + Kualitas Data Karyawan. */
class HrWorkspaceController extends Controller
{
    public function index(Request $request, HrWorkspace $ws)
    {
        return view('hr-workspace.index', ['items' => $ws->items($request->user()), 'details' => $ws->details()]);
    }

    public function quality(Request $request)
    {
        $companyId = $request->filled('company') ? (int) $request->company : null;
        $res = (new DataQuality())->run($companyId);
        $open = $request->query('cek');

        $rows = collect();
        if ($open) {
            $check = collect($res['checks'])->firstWhere('key', $open);
            if ($check) {
                $rows = Employee::with(['position:id,name', 'company:id,name'])->whereIn('id', $check['ids'])->orderBy('name')->get();
            }
        }

        if ($request->boolean('export')) {
            $lines = [['Temuan', 'Tingkat', 'Nama', 'NIP', 'PT']];
            foreach ($res['checks'] as $c) {
                if ($c['count'] === 0) {
                    continue;
                }
                foreach (Employee::with('company:id,name')->whereIn('id', $c['ids'])->orderBy('name')->get() as $e) {
                    $lines[] = [$c['label'], $c['severity'], $e->name, $e->nip, $e->company?->name];
                }
            }

            return response()->streamDownload(function () use ($lines) {
                $h = fopen('php://output', 'w');
                fwrite($h, "\xEF\xBB\xBF");
                foreach ($lines as $l) {
                    fputcsv($h, $l);
                }
                fclose($h);
            }, 'kualitas-data-karyawan-' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('hr-workspace.quality', [
            'res' => $res, 'rows' => $rows, 'open' => $open, 'companyId' => $companyId,
            'companies' => Company::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
