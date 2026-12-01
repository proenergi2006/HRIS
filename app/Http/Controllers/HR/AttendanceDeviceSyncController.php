<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Services\AttendanceScanRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AttendanceDeviceSyncController extends Controller
{
    private function validated(Request $request): array
    {
        return $request->validate([
            'cloud_id'   => 'required|string',
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
        ]);
    }

    /**
     * Ambil log dari Fingerspot (get_attlog). Return [scans, errorMessage].
     * Batas API: maks 2 hari per request (inklusif), data maks 60 hari ke belakang.
     */
    private function fetchScans(array $data): array
    {
        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end   = Carbon::parse($data['end_date'])->startOfDay();
        if ($start->diffInDays($end) > 1) {
            return [null, 'Fingerspot hanya mengizinkan rentang maksimal 2 hari per tarikan.'];
        }
        if ($start->lt(now()->subDays(60)->startOfDay())) {
            return [null, 'Fingerspot hanya menyimpan data 60 hari ke belakang.'];
        }

        // withToken() = header "Authorization: Bearer <token>" — dipasang SEBELUM ->post()
        $response = Http::withToken(config('services.fingerspot.token'))
            ->post(config('services.fingerspot.base_url') . '/api/get_attlog', [
                'trans_id'   => (string) Str::uuid(),
                'cloud_id'   => $data['cloud_id'],
                'start_date' => $data['start_date'],
                'end_date'   => $data['end_date'],
            ]);

        if (! $response->successful()) {
            return [null, 'Gagal hubungi Fingerspot (HTTP ' . $response->status() . '): ' . $response->body()];
        }

        // Urut kronologis supaya scan masuk paling awal / keluar paling akhir benar saat disimpan
        return [collect($response->json('data') ?? [])->sortBy('scan_date')->values(), null];
    }

    /** Tarik log lalu tampilkan sebagai preview (BELUM disimpan ke attendance_records). */
    public function pull(Request $request)
    {
        $data = $this->validated($request);
        [$scans, $error] = $this->fetchScans($data);
        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        $pins      = $scans->pluck('pin')->map(fn ($p) => (string) $p)->unique()->values();
        $employees = Employee::whereIn('finger_id', $pins)->get()->keyBy('finger_id');

        $rows = $scans->map(function ($scan) use ($employees) {
            $emp = $employees->get((string) $scan['pin']);
            return [
                'pin'           => $scan['pin'],
                'employee_name' => $emp?->name,
                'scan_date'     => $scan['scan_date'],
                'verify'        => (int) $scan['verify'],
                'status_scan'   => (int) $scan['status_scan'],
                'work_code'     => $scan['work_code'] ?? null,
                'photo_url'     => $scan['photo_url'] ?? null,
            ];
        });

        return view('hr.attendance.pull-preview', [
            'rows'      => $rows,
            'cloudId'   => $data['cloud_id'],
            'startDate' => $data['start_date'],
            'endDate'   => $data['end_date'],
        ]);
    }

    /** Tarik ulang dari Fingerspot (bukan dari input klien) lalu simpan ke rekap absensi. */
    public function save(Request $request)
    {
        $data = $this->validated($request);
        [$scans, $error] = $this->fetchScans($data);
        if ($error) {
            return redirect()->route('hr.attendance.import.form')->with('error', $error);
        }

        $saved = 0;
        $skipped = [];
        foreach ($scans as $scan) {
            $record = AttendanceScanRecorder::record(
                (string) $scan['pin'],
                $scan['scan_date'],
                (string) $scan['status_scan'],
                $scan['photo_url'] ?? null
            );
            $record ? $saved++ : $skipped[(string) $scan['pin']] = true;
        }

        $msg = "{$saved} scan disimpan ke rekap absensi.";
        if ($skipped) {
            $msg .= ' Pin tidak dikenali (isi Finger ID karyawan): ' . implode(', ', array_keys($skipped)) . '.';
        }

        return redirect()->route('hr.attendance.index')->with($saved ? 'success' : 'error', $msg);
    }
}
