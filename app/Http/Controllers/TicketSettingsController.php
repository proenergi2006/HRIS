<?php

namespace App\Http\Controllers;

use App\Models\HrTicket;
use App\Models\HrTicketMacro;
use App\Models\HrTicketRule;
use App\Models\User;
use Illuminate\Http\Request;

/** Pengaturan tiket HR: balasan cepat (macro) dan penetapan otomatis per kategori. */
class TicketSettingsController extends Controller
{
    public function index()
    {
        $hr = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['hr_manager', 'hr_admin', 'admin']))->orderBy('name')->get(['id', 'name']);

        return view('tickets.settings', [
            'macros' => HrTicketMacro::orderBy('sort_order')->orderBy('title')->get(),
            'rules' => HrTicketRule::pluck('assigned_to_user_id', 'category'),
            'hr' => $hr, 'categories' => HrTicket::$categories,
        ]);
    }

    public function storeMacro(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:120', 'body' => 'required|string|max:4000',
            'category' => 'nullable|in:' . implode(',', array_keys(HrTicket::$categories)),
        ]);
        HrTicketMacro::create($data);

        return back()->with('status', __('Balasan cepat disimpan.'));
    }

    public function destroyMacro(HrTicketMacro $macro)
    {
        $macro->delete();

        return back()->with('status', __('Balasan cepat dihapus.'));
    }

    public function saveRules(Request $request)
    {
        $rules = (array) $request->input('rules', []);
        foreach (array_keys(HrTicket::$categories) as $cat) {
            $uid = $rules[$cat] ?? null;
            if ($uid && User::whereKey($uid)->exists()) {
                HrTicketRule::updateOrCreate(['category' => $cat], ['assigned_to_user_id' => (int) $uid]);
            } else {
                HrTicketRule::where('category', $cat)->delete();
            }
        }

        return back()->with('status', __('Aturan penetapan otomatis disimpan.'));
    }
}
