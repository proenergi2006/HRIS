<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Pencarian cepat untuk palet Ctrl+K: hanya karyawan, hanya untuk yang berhak melihat Data Karyawan. */
class GlobalSearchController extends Controller
{
    public function employees(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->can('employee-master.view')) {
            return response()->json(['results' => []]);
        }

        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $like = '%' . addcslashes($q, '%_\\') . '%';
        $rows = Employee::query()->with(['position:id,name', 'department:id,name'])
            ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('nip', 'like', $like))
            ->orderByDesc('is_active')->orderBy('name')->limit(8)->get();

        return response()->json(['results' => $rows->map(fn ($e) => [
            'title'  => $e->name,
            'sub'    => trim(($e->nip ? $e->nip . ' · ' : '') . ($e->position?->name ?? '') . ($e->department?->name ? ' · ' . $e->department->name : ''), ' ·'),
            'url'    => route('appraisal.employees.show', $e),
            'active' => (bool) $e->is_active,
            'avatar' => $e->avatarUrl(),
            'initials' => $e->initials(),
        ])->values()]);
    }
}
