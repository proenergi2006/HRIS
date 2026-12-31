<?php

namespace App\Http\Controllers;

use App\Models\Reaction;
use Illuminate\Http\Request;

class ReactionController extends Controller
{
    public function toggle(Request $request)
    {
        $data = $request->validate([
            'type'  => 'required|in:' . implode(',', Reaction::TYPES),
            'id'    => 'required|integer|min:1',
            'emoji' => 'required|in:' . implode(',', Reaction::EMOJIS),
        ]);
        $uid = $request->user()->id;

        $existing = Reaction::where(['user_id' => $uid, 'target_type' => $data['type'], 'target_id' => $data['id'], 'emoji' => $data['emoji']])->first();
        if ($existing) {
            $existing->delete();
        } else {
            Reaction::create(['user_id' => $uid, 'target_type' => $data['type'], 'target_id' => $data['id'], 'emoji' => $data['emoji']]);
        }

        $sum = Reaction::summary($data['type'], [$data['id']], $uid)[$data['id']] ?? [];

        return response()->json(['ok' => true, 'summary' => $sum]);
    }
}
