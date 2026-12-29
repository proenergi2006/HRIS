<?php

namespace App\Http\Controllers\Reimbursement;

use App\Http\Controllers\Controller;
use App\Models\Reimbursement\ReimbursementBalance;
use App\Models\User;
use Illuminate\Http\Request;

class ReimbursementBalanceController extends Controller
{
    public function index(Request $request)
    {
        $year   = $request->year ?? now()->year;
        // Default: hanya akun yang tertaut ke data karyawan (akun admin/uji tanpa karyawan disembunyikan).
        $semua  = $request->boolean('semua');
        $users  = User::with('employee.company')
            ->when(! $semua, fn ($q) => $q->whereHas('employee'))
            ->orderBy('name')->get();
        $balances = ReimbursementBalance::with('user')
            ->where('period_year', $year)
            ->where('balance_type', 'medical')
            ->orderBy('user_id')
            ->get()
            ->keyBy('user_id');

        return view('admin.reimbursement.balances', compact('users', 'balances', 'year', 'semua'));
    }

    public function upsert(Request $request)
    {
        $request->validate([
            'year'            => 'required|integer|min:2020|max:2100',
            'balances'        => 'required|array',
            'balances.*.user_id'         => 'required|exists:users,id',
            'balances.*.initial_balance' => 'required|integer|min:0',
        ]);

        $saved = 0;
        foreach ($request->balances as $row) {
            // Lewati user yang belum punya saldo & dibiarkan 0 — supaya tidak membuat ratusan baris kosong.
            $existing = ReimbursementBalance::where('user_id', $row['user_id'])
                ->where('period_year', $request->year)->where('balance_type', 'medical')->first();
            if (! $existing && (int) $row['initial_balance'] === 0) { continue; }
            if ($existing && (int) $existing->initial_balance === (int) $row['initial_balance']) { continue; }
            $saved++;
            ReimbursementBalance::updateOrCreate(
                [
                    'user_id'      => $row['user_id'],
                    'period_year'  => $request->year,
                    'balance_type' => 'medical',
                ],
                [
                    'initial_balance' => $row['initial_balance'],
                ]
            );
        }

        return back()->with('status', $saved ? __('Saldo :saved karyawan berhasil disimpan.', ['saved' => $saved]) : __('Tidak ada perubahan saldo.'));
    }
}
