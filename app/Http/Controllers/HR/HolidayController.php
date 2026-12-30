<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\PublicHoliday;
use Illuminate\Http\Request;

/** Kalender libur nasional & cuti bersama — dipakai payroll (hari kerja), cuti, dan lembur. */
class HolidayController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->get('year', now()->year);
        $holidays = PublicHoliday::whereYear('date', $year)->orderBy('date')->get();

        return view('hr.holidays.index', compact('year', 'holidays'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date|unique:public_holidays,date',
            'name' => 'required|string|max:150',
            'type' => 'required|in:national,collective_leave',
        ]);
        PublicHoliday::create($data);

        return redirect()->route('hr.holidays.index', ['year' => substr($data['date'], 0, 4)])->with('success', __('Hari libur ditambahkan.'));
    }

    public function destroy(PublicHoliday $holiday)
    {
        $year = $holiday->date->year;
        $holiday->delete();

        return redirect()->route('hr.holidays.index', ['year' => $year])->with('success', __('Hari libur dihapus.'));
    }

    /** Isi libur bertanggal tetap (1 Jan, 1 Mei, 1 Jun, 17 Agu, 25 Des). Libur keagamaan/cuti bersama harus diinput dari SKB 3 Menteri. */
    public function seedFixed(Request $request)
    {
        $year = (int) $request->input('year', now()->year);
        $fixed = ["$year-01-01" => 'Tahun Baru Masehi', "$year-05-01" => 'Hari Buruh Internasional',
            "$year-06-01" => 'Hari Lahir Pancasila', "$year-08-17" => 'Hari Kemerdekaan RI', "$year-12-25" => 'Hari Raya Natal'];
        $added = 0;
        foreach ($fixed as $date => $name) {
            $added += PublicHoliday::firstOrCreate(['date' => $date], ['name' => $name, 'type' => 'national'])->wasRecentlyCreated ? 1 : 0;
        }

        return redirect()->route('hr.holidays.index', ['year' => $year])
            ->with('success', __(':n libur bertanggal tetap ditambahkan. Libur keagamaan & cuti bersama diinput sesuai SKB 3 Menteri.', ['n' => $added]));
    }
}
