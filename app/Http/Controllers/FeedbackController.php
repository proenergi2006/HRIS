<?php

namespace App\Http\Controllers;

use App\Models\Feedback;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:' . implode(',', array_keys(Feedback::$types)),
            'message' => 'required|string|min:5|max:2000',
            'url' => 'nullable|string|max:500',
        ]);
        Feedback::create([
            'user_id' => $request->user()->id, 'type' => $data['type'], 'message' => $data['message'],
            'url' => $data['url'] ?? null, 'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
        ]);

        return response()->json(['ok' => true]);
    }

    public function index(Request $request)
    {
        $status = (string) $request->query('status', '');
        $items = Feedback::with('user:id,name,email')
            ->when(isset(Feedback::$statuses[$status]), fn ($q) => $q->where('status', $status))
            ->orderByRaw("status = 'selesai'")->orderByDesc('id')->paginate(30)->withQueryString();

        return view('feedback.index', compact('items', 'status'));
    }

    public function status(Request $request, Feedback $feedback)
    {
        $data = $request->validate(['status' => 'required|in:' . implode(',', array_keys(Feedback::$statuses))]);
        $feedback->update(['status' => $data['status']]);

        return back()->with('success', __('Status diperbarui.'));
    }
}
