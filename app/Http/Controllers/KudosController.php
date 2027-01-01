<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\HR\Kudos;
use App\Notifications\GenericNotification;
use Illuminate\Http\Request;

/** Recognition / Kudos — apresiasi non-finansial antar karyawan, semua user login. */
class KudosController extends Controller
{
    public function index(Request $request)
    {
        $employee = $request->user()->employee;

        $feed = Kudos::with(['fromEmployee', 'toEmployee'])
            ->latest()->take(30)->get();

        $colleagues = $employee
            ? Employee::where('is_active', true)->where('company_id', $employee->company_id)
                ->where('id', '!=', $employee->id)->orderBy('name')->get()
            : collect();

        $leaderboard = Kudos::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->selectRaw('to_employee_id, count(*) as total')
            ->groupBy('to_employee_id')
            ->orderByDesc('total')
            ->with('toEmployee')
            ->take(5)->get();

        return view('kudos.index', compact('feed', 'colleagues', 'leaderboard', 'employee'));
    }

    public function store(Request $request)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, __('Akun Anda belum terhubung ke data karyawan.'));

        $data = $request->validate([
            'to_employee_id' => 'required|exists:employees,id',
            'category'       => 'required|in:teamwork,innovation,leadership,customer_focus,integrity,excellence',
            'message'        => 'required|string|max:500',
        ]);
        abort_if((int) $data['to_employee_id'] === $employee->id, 422, __('Tidak bisa memberi apresiasi ke diri sendiri.'));

        $kudos = Kudos::create([
            'from_employee_id' => $employee->id,
            'to_employee_id'   => $data['to_employee_id'],
            'company_id'       => $employee->company_id,
            'category'         => $data['category'],
            'message'          => $data['message'],
        ]);

        $toUser = $kudos->toEmployee?->user;
        if ($toUser) {
            $toUser->notify(new GenericNotification(
                'Anda Mendapat Apresiasi!',
                $employee->name . ' — ' . Kudos::$categoryLabels[$data['category']] . ': "' . \Illuminate\Support\Str::limit($data['message'], 80) . '"',
                route('kudos.index'),
                Kudos::$categoryIcons[$data['category']],
                'kudos'
            ));
        }

        return back()->with('success', __('Apresiasi terkirim ke :name.', ['name' => $kudos->toEmployee?->name]));
    }

    /** Ucapan ulang tahun satu klik dari dashboard: sekali per pasangan per tahun, hanya untuk yang berulang tahun dalam jendela ±3 hari. */
    public function birthday(Request $request)
    {
        $me = $request->user()->employee;
        abort_unless($me, 403, __('Akun Anda belum terhubung ke data karyawan.'));
        $data = $request->validate(['to_employee_id' => 'required|exists:employees,id', 'note' => 'nullable|string|max:200']);
        $to = \App\Models\Employee::findOrFail($data['to_employee_id']);
        abort_if($to->id === $me->id, 422, __('Tidak bisa memberi apresiasi ke diri sendiri.'));

        $near = $to->birth_date && collect(range(-3, 7))->contains(function ($d) use ($to) {
            return $to->birth_date->format('m-d') === now()->addDays($d)->format('m-d');
        });
        abort_unless($near, 422, __('Belum waktunya mengucapkan ulang tahun.'));

        $already = Kudos::where('from_employee_id', $me->id)->where('to_employee_id', $to->id)
            ->where('category', 'birthday')->whereYear('created_at', now()->year)->exists();
        if ($already) {
            return back()->with('success', __('Anda sudah mengirim ucapan ke :name.', ['name' => $to->name]));
        }

        $note = trim((string) ($data['note'] ?? ''));
        $msg = $note !== '' ? $note : __('Selamat ulang tahun! Semoga sehat, bahagia, dan sukses selalu.');
        Kudos::create(['from_employee_id' => $me->id, 'to_employee_id' => $to->id, 'company_id' => $me->company_id, 'category' => 'birthday', 'message' => $msg]);

        if ($toUser = $to->user) {
            $toUser->notify(new GenericNotification(
                __('Ucapan ulang tahun untuk Anda'), $me->name . ': "' . \Illuminate\Support\Str::limit($msg, 80) . '"', route('dashboard'), Kudos::$categoryIcons['birthday'], 'wishes'
            ));
        }

        return back()->with('success', __('Ucapan terkirim ke :name.', ['name' => $to->name]));
    }
}
