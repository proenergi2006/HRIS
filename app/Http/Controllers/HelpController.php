<?php

namespace App\Http\Controllers;

use App\Models\HelpArticle;
use Illuminate\Http\Request;

class HelpController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(HelpArticle::ready(), 404);
        $q = trim((string) $request->query('q', ''));
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $items = HelpArticle::where('is_published', true)
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('title', 'like', $like)->orWhere('body', 'like', $like)))
            ->orderBy('category')->orderBy('sort')->get()->groupBy('category');

        return view('help.index', compact('items', 'q'));
    }

    public function manage()
    {
        abort_unless(HelpArticle::ready(), 404);

        return view('help.manage', ['items' => HelpArticle::orderBy('category')->orderBy('sort')->get()]);
    }

    public function store(Request $request)
    {
        HelpArticle::create($this->data($request));

        return back()->with('success', __('Artikel ditambahkan.'));
    }

    public function update(Request $request, HelpArticle $article)
    {
        $article->update($this->data($request));

        return back()->with('success', __('Artikel diperbarui.'));
    }

    public function destroy(HelpArticle $article)
    {
        $article->delete();

        return back()->with('success', __('Artikel dihapus.'));
    }

    private function data(Request $request): array
    {
        $d = $request->validate([
            'category' => 'required|string|max:40', 'title' => 'required|string|max:200', 'body' => 'required|string|max:5000',
            'sort' => 'nullable|integer|min:0|max:9999', 'is_published' => 'nullable|boolean',
        ]);
        $d['sort'] = $d['sort'] ?? 0;
        $d['is_published'] = $request->boolean('is_published', true);

        return $d;
    }
}
