<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\HR\AttendanceDevice;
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
            'device'     => 'required|string', // id mesin, atau 'all'
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
        ]);
    }

    /**
     * Ambil log dari Fingerspot (get_attlog). Return [scans, errorMessage].
     * Batas API: maks 2 hari per request (inklusif), data maks 60 hari ke belakang.
     */
    private function fetchScans(array $data, AttendanceDevice $device): array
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
                'cloud_id'   => $device->cloud_id,
                'start_date' => $data['start_date'],
                'end_date'   => $data['end_date'],
            ]);

        if (! $response->successful()) {
            return [null, 'Gagal hubungi Fingerspot (HTTP ' . $response->status() . '): ' . $response->body()];
        }

        // Urut kronologis supaya scan masuk paling awal / keluar paling akhir benar saat disimpan
        return [collect($response->json('data') ?? [])->sortBy('scan_date')->values(), null];
    }

    /** @return \Illuminate\Support\Collection<int, AttendanceDevice> */
    private function devicesFor(array $data)
    {
        $q = AttendanceDevice::where('is_active', true)->orderBy('name');
        return $data['device'] === 'all' ? $q->get() : $q->where('id', $data['device'])->get();
    }

    /** Tarik log lalu tampilkan sebagai preview (BELUM disimpan ke attendance_records). */
    public function pull(Request $request)
    {
        $data    = $this->validated($request);
        $devices = $this->devicesFor($data);
        if ($devices->isEmpty()) {
            return back()->withInput()->with('error', __('Mesin tidak ditemukan / tidak aktif. Daftarkan di menu Mesin Absensi.'));
        }

        $rows = collect();
        foreach ($devices as $device) {
            [$scans, $error] = $this->fetchScans($data, $device);
            if ($error) {
                return back()->withInput()->with('error', '[' . $device->name . '] ' . __($error));
            }
            foreach ($scans as $scan) {
                $emp = AttendanceScanRecorder::findEmployee((string) $scan['pin'], $device);
                $rows->push([
                    'device'        => $device->name,
                    'pin'           => $scan['pin'],
                    'employee_name' => $emp?->name,
                    'scan_date'     => $scan['scan_date'],
                    'verify'        => (int) $scan['verify'],
                    'status_scan'   => (int) $scan['status_scan'],
                    'work_code'     => $scan['work_code'] ?? null,
                    'photo_url'     => $scan['photo_url'] ?? null,
                ]);
            }
        }

        return view('hr.attendance.pull-preview', [
            'rows'       => $rows->sortBy('scan_date')->values(),
            'deviceName' => $devices->count() > 1 ? 'Semua mesin' : $devices->first()->name,
            'device'     => $data['device'],
            'startDate'  => $data['start_date'],
            'endDate'    => $data['end_date'],
        ]);
    }

    /** Tarik ulang dari Fingerspot (bukan dari input klien) lalu simpan ke rekap absensi. */
    public function save(Request $request)
    {
        $data    = $this->validated($request);
        $devices = $this->devicesFor($data);

        $saved = 0;
        $skipped = [];
        foreach ($devices as $device) {
            [$scans, $error] = $this->fetchScans($data, $device);
            if ($error) {
                return redirect()->route('hr.attendance.import.form')->with('error', '[' . $device->name . '] ' . __($error));
            }
            foreach ($scans as $scan) {
                $record = AttendanceScanRecorder::record(
                    (string) $scan['pin'], $scan['scan_date'], (string) $scan['status_scan'], $scan['photo_url'] ?? null, $device
                );
                $record ? $saved++ : $skipped[$device->name . ' pin ' . $scan['pin']] = true;
            }
        }

        $msg = "{$saved} scan diproses ke rekap absensi.";
        if ($skipped) {
            $msg .= ' Pin tidak dikenali (cek Finger ID & cabang karyawan): ' . implode(', ', array_keys($skipped)) . '.';
        }

        return redirect()->route('hr.attendance.index')->with($saved ? 'success' : 'error', $msg);
    }
}
