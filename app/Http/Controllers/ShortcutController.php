<?php

namespace App\Http\Controllers;

use App\Models\UserShortcut;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShortcutController extends Controller
{
    /** Sematkan halaman bila belum ada, lepas bila sudah ada. */
    public function toggle(Request $request): JsonResponse
    {
        $data = $request->validate(['title' => 'required|string|max:120', 'url' => 'required|string|max:255']);
        $url = $this->normalise($data['url'], $request);
        if ($url === null) {
            return response()->json(['message' => __('Alamat halaman tidak valid.')], 422);
        }

        $q = UserShortcut::where('user_id', $request->user()->id)->where('url', $url);
        if ($existing = $q->first()) {
            $existing->delete();

            return response()->json(['pinned' => false, 'message' => __('Pintasan dilepas.')]);
        }

        if (UserShortcut::where('user_id', $request->user()->id)->count() >= UserShortcut::MAX) {
            return response()->json(['message' => __('Maksimal :n pintasan. Lepas salah satu dulu.', ['n' => UserShortcut::MAX])], 422);
        }

        UserShortcut::create(['user_id' => $request->user()->id, 'title' => trim(strip_tags($data['title'])), 'url' => $url]);

        return response()->json(['pinned' => true, 'message' => __('Halaman disematkan ke dashboard.')]);
    }

    /** Hanya path internal; absolut ke host sendiri diubah jadi path, selain itu ditolak. */
    private function normalise(string $url, Request $request): ?string
    {
        $parts = parse_url($url);
        if ($parts === false) {
            return null;
        }
        if (isset($parts['host']) && strcasecmp($parts['host'], $request->getHost()) !== 0) {
            return null;
        }
        $path = $parts['path'] ?? '/';
        if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//') || $path === '/logout' || str_starts_with($path, '/search') || str_starts_with($path, '/shortcuts')) {
            return null;
        }

        return $path . (isset($parts['query']) ? '?' . $parts['query'] : '');
    }
}
