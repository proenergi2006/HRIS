<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Employee;
use App\Models\PolicyAck;
use App\Models\PolicyDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PolicyController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        $cat = (string) $request->query('category', '');
        $like = '%' . addcslashes($q, '%_\\') . '%';

        $docs = PolicyDocument::visibleTo($user)
            ->when($cat !== '' && isset(PolicyDocument::$categories[$cat]), fn ($w) => $w->where('category', $cat))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('title', 'like', $like)->orWhere('description', 'like', $like)))
            ->orderBy('category')->orderBy('title')->get();

        $acked = PolicyAck::where('user_id', $user->id)->get()->groupBy('policy_document_id')
            ->map(fn ($g) => $g->pluck('version')->all());

        return view('policies.index', compact('docs', 'acked', 'q', 'cat'));
    }

    public function download(Request $request, PolicyDocument $document)
    {
        abort_unless(PolicyDocument::visibleTo($request->user())->whereKey($document->id)->exists() || $request->user()->can('announcement.edit'), 403);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function ack(Request $request, PolicyDocument $document)
    {
        abort_unless(PolicyDocument::visibleTo($request->user())->whereKey($document->id)->exists(), 403);
        PolicyAck::firstOrCreate(
            ['policy_document_id' => $document->id, 'user_id' => $request->user()->id, 'version' => $document->version],
            ['acked_at' => now()]
        );

        return back()->with('success', __('Tercatat: Anda sudah membaca ":t".', ['t' => $document->title]));
    }

    // ── HR ──────────────────────────────────────────────────────────────
    public function manage()
    {
        $docs = PolicyDocument::with('company:id,name')->orderByDesc('id')->get();
        $stats = [];
        foreach ($docs as $d) {
            $targets = $this->targets($d);
            $done = PolicyAck::where('policy_document_id', $d->id)->where('version', $d->version)->whereIn('user_id', $targets->pluck('user_id'))->pluck('user_id');
            $stats[$d->id] = ['total' => $targets->count(), 'done' => $done->count(), 'missing' => $targets->whereNotIn('user_id', $done)->pluck('name')->values()];
        }

        return view('policies.manage', ['docs' => $docs, 'stats' => $stats, 'companies' => Company::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200', 'category' => 'required|in:' . implode(',', array_keys(PolicyDocument::$categories)),
            'description' => 'nullable|string|max:1000', 'company_id' => 'nullable|exists:companies,id',
            'file' => 'required|file|max:10240|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg',
        ]);
        $file = $request->file('file');
        PolicyDocument::create([
            'title' => $data['title'], 'category' => $data['category'], 'description' => $data['description'] ?? null,
            'company_id' => $data['company_id'] ?? null, 'version' => 1, 'is_active' => true,
            'file_path' => $file->store('policies', 'local'), 'original_name' => $file->getClientOriginalName(),
            'created_by_user_id' => $request->user()->id,
        ]);

        return back()->with('success', __('Dokumen ditambahkan.'));
    }

    /** Unggah versi baru → versi naik, konfirmasi "sudah baca" diminta ulang. */
    public function update(Request $request, PolicyDocument $document)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200', 'description' => 'nullable|string|max:1000',
            'file' => 'nullable|file|max:10240|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg', 'is_active' => 'nullable|boolean',
        ]);
        $document->title = $data['title'];
        $document->description = $data['description'] ?? null;
        if ($request->has('is_active')) {
            $document->is_active = (bool) $data['is_active'];
        }
        if ($file = $request->file('file')) {
            Storage::disk('local')->delete($document->file_path);
            $document->file_path = $file->store('policies', 'local');
            $document->original_name = $file->getClientOriginalName();
            $document->version++;
        }
        $document->save();

        return back()->with('success', __('Dokumen diperbarui.'));
    }

    public function destroy(PolicyDocument $document)
    {
        Storage::disk('local')->delete($document->file_path);
        PolicyAck::where('policy_document_id', $document->id)->delete();
        $document->delete();

        return back()->with('success', __('Dokumen dihapus.'));
    }

    private function targets(PolicyDocument $d)
    {
        return Employee::where('is_active', true)->whereNotNull('user_id')
            ->when($d->company_id, fn ($q, $c) => $q->where('company_id', $c))->orderBy('name')->get(['id', 'name', 'user_id']);
    }
}
