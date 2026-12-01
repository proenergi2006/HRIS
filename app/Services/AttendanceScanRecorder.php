<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\HR\AttendanceRecord;
use Illuminate\Support\Carbon;

class AttendanceScanRecorder
{
    /**
     * Simpan satu record scan (dari webhook spontan ATAU hasil tarik get_attlog) ke attendance_records.
     * Return null kalau pin tidak dikenali (employee tidak ditemukan), atau AttendanceRecord kalau berhasil.
     */
    public static function record(string $pin, string $scanDateTime, string $statusScan, ?string $photoUrl = null): ?AttendanceRecord
    {
        $employee = Employee::where('finger_id', $pin)->first();
        if (! $employee) {
            return null;
        }

        $scan = Carbon::parse($scanDateTime);
        $date = $scan->toDateString();

        $existing = AttendanceRecord::where('employee_id', $employee->id)
            ->where('date', $date)
            ->first();

        $fields = [
            'company_id' => $employee->company_id,
            'source'     => 'mesin',
        ];

        // status_scan: 0=masuk, 1=keluar (kode lain diabaikan dulu, lihat catatan di README/percakapan)
        if ($statusScan === '0') {
            // Jam masuk PALING AWAL yang dipertahankan — scan masuk berikutnya di hari
            // yang sama (mis. keluar-masuk lagi siang hari) tidak boleh menimpa.
            if (! $existing || ! $existing->check_in) {
                $fields['check_in'] = $scan->format('H:i');
                if ($photoUrl) {
                    $fields['photo_url'] = $photoUrl; // foto scan masuk
                }

                $cutoff = Carbon::parse($date . ' 08:00');
                $isLate = $scan->gt($cutoff);
                $fields['status']       = $isLate ? 'telat' : 'hadir';
                $fields['late_minutes'] = $isLate ? (int) abs($cutoff->diffInMinutes($scan)) : 0;
            }
        } elseif ($statusScan === '1') {
            $fields['check_out'] = $scan->format('H:i');
            if ($photoUrl) {
                $fields['check_out_photo_url'] = $photoUrl; // foto scan pulang
            }
        }

        return AttendanceRecord::updateOrCreate(
            ['employee_id' => $employee->id, 'date' => $date],
            $fields
        );
    }
}
