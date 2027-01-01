<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Notification Center — riwayat notifikasi in-app (bel header), semua user login. */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';
        $q = trim((string) $request->query('q', ''));
        $like = '%' . addcslashes($q, '%_\\') . '%';

        $query = $request->user()->notifications();
        if ($filter === 'unread') {
            $query = $request->user()->unreadNotifications();
        }
        if ($q !== '') {
            $query->where('data', 'like', $like);
        }
        $notifications = $query->paginate(20)->withQueryString();
        $unread = $request->user()->unreadNotifications()->count();

        return view('notifications.index', compact('notifications', 'filter', 'q', 'unread'));
    }

    /** Klik notifikasi dari dropdown bel — tandai dibaca lalu lempar ke URL tujuannya. */
    public function read(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->where('id', $id)->first();
        abort_unless($notification, 404);

        $notification->markAsRead();

        return redirect($notification->data['url'] ?? route('notifications.index'));
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', __('Semua notifikasi ditandai sudah dibaca.'));
    }

    /** Hapus notifikasi yang sudah dibaca (merapikan daftar). */
    public function clearRead(Request $request)
    {
        $n = $request->user()->notifications()->whereNotNull('read_at')->delete();

        return back()->with('success', __(':n notifikasi yang sudah dibaca dihapus.', ['n' => $n]));
    }
}
