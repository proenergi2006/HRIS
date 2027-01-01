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

    /** Pengumuman, dokumen/kebijakan, dan kudos — untuk semua user login. */
    public function content(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        if (! $user || mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $out = [];

        try {
            foreach (\App\Models\Announcement::published()->visibleTo($user)->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('body', 'like', $like))->latest('id')->limit(4)->get() as $a) {
                $out[] = ['title' => $a->title, 'sub' => __('Pengumuman'), 'url' => route('announcements.show', $a), 'kind' => 'content'];
            }
            if (\App\Models\PolicyDocument::ready()) {
                foreach (\App\Models\PolicyDocument::visibleTo($user)->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('description', 'like', $like))->limit(4)->get() as $d) {
                    $out[] = ['title' => $d->title, 'sub' => __('Dokumen') . ' · ' . __(\App\Models\PolicyDocument::$categories[$d->category] ?? $d->category), 'url' => route('policies.index', ['q' => $d->title]), 'kind' => 'content'];
                }
            }
            if (\App\Models\HelpArticle::ready()) {
                foreach (\App\Models\HelpArticle::where('is_published', true)->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('body', 'like', $like))->limit(3)->get() as $h) {
                    $out[] = ['title' => $h->title, 'sub' => __('Pusat Bantuan'), 'url' => route('help.index', ['q' => $q]), 'kind' => 'content'];
                }
            }
            foreach (\App\Models\HR\Kudos::with('toEmployee:id,name', 'fromEmployee:id,name')->where('message', 'like', $like)->latest('id')->limit(3)->get() as $k) {
                $out[] = ['title' => \Illuminate\Support\Str::limit($k->message, 60), 'sub' => __('Apresiasi') . ' · ' . ($k->fromEmployee?->name ?? '') . ' → ' . ($k->toEmployee?->name ?? ''), 'url' => route('kudos.index'), 'kind' => 'content'];
            }
        } catch (\Throwable) {
        }

        return response()->json(['results' => $out]);
    }
}
