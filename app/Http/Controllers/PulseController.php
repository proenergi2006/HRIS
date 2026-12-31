<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\PulseCheck;
use Illuminate\Http\Request;

class PulseController extends Controller
{
    /** Karyawan menjawab 1-5; satu jawaban per minggu (bisa diganti selama minggu yang sama). */
    public function store(Request $request)
    {
        abort_unless(PulseCheck::ready(), 404);
        $data = $request->validate(['score' => 'required|integer|between:1,5']);
        $user = $request->user();

        PulseCheck::updateOrCreate(
            ['user_id' => $user->id, 'week' => PulseCheck::currentWeek()],
            ['score' => $data['score'], 'company_id' => $user->employee?->company_id]
        );

        return back()->with('success', __('Terima kasih! Jawaban Anda tercatat secara anonim.'));
    }

    /** HR: tren rata-rata per minggu (anonim — minggu dengan < 3 jawaban disembunyikan). */
    public function index(Request $request)
    {
        abort_unless(PulseCheck::ready(), 404);
        $companyId = $request->filled('company') ? (int) $request->company : null;
        $from = now()->startOfWeek()->subWeeks(11)->toDateString();

        $rows = PulseCheck::where('week', '>=', $from)
            ->when($companyId, fn ($q, $c) => $q->where('company_id', $c))
            ->selectRaw('week, count(*) as n, avg(score) as avg_score')->groupBy('week')->orderBy('week')->get()->keyBy(fn ($r) => $r->week->toDateString());

        $weeks = [];
        for ($i = 11; $i >= 0; $i--) {
            $w = now()->startOfWeek()->subWeeks($i);
            $r = $rows->get($w->toDateString());
            $n = $r ? (int) $r->n : 0;
            $weeks[] = ['label' => $w->format('d/m'), 'n' => $n, 'avg' => $r && $n >= PulseCheck::MIN_RESPONSES ? round((float) $r->avg_score, 2) : null];
        }
        $headcount = \App\Models\Employee::where('is_active', true)->when($companyId, fn ($q, $c) => $q->where('company_id', $c))->count();

        return view('pulse.index', [
            'weeks' => $weeks, 'headcount' => $headcount, 'companyId' => $companyId,
            'companies' => Company::where('is_active', true)->orderBy('name')->get(),
            'min' => PulseCheck::MIN_RESPONSES,
        ]);
    }
}
