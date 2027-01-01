<?php

namespace App\Http\Controllers;

use App\Services\YearReview;
use Illuminate\Http\Request;

class YearReviewController extends Controller
{
    public function show(Request $request, ?int $year = null)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, __('Akun Anda belum terhubung ke data karyawan.'));
        $year = $year ?: (now()->month === 1 ? now()->year - 1 : now()->year);
        abort_if($year < 2000 || $year > now()->year, 404);

        return view('year-review.show', ['r' => app(YearReview::class)->for($employee, $year), 'name' => $employee->name]);
    }
}
