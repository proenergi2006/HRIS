<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HR\AttendanceDevice;
use App\Services\AttendanceScanRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AttendanceWebhookController extends Controller
{
    /**
     * Webhook Fingerspot (spontan): dipanggil mesin setiap ada scan.
     * Jika FINGERSPOT_WEBHOOK_SECRET diisi, request wajib membawa ?secret=... yang sama.
     */
    public function store(Request $request)
    {
        $secret = config('services.fingerspot.webhook_secret');
        if ($secret && ! hash_equals((string) $secret, (string) $request->query('secret'))) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        // URL webhook yang sama dipakai semua jenis callback Fingerspot (get_userinfo, set_time, dst).
        // Hanya 'attlog' (scan absensi) yang diproses; sisanya diakui saja supaya tidak di-retry.
        if ($request->input('type') !== 'attlog') {
            return response()->json(['success' => true, 'trans_id' => $request->input('trans_id'), 'message' => 'diabaikan']);
        }

        // Mesin bisa mengirim angka (pin/verify/status_scan) sebagai int — samakan jadi string dulu
        foreach (['pin', 'verify', 'status_scan'] as $k) {
            if (is_scalar($request->input("data.$k"))) {
                $request->merge(['data' => array_merge($request->input('data'), [$k => (string) $request->input("data.$k")])]);
            }
        }

        $payload = $request->validate([
            'type'             => 'required|string',
            'cloud_id'         => 'required|string',
            'trans_id'         => 'nullable|string',
            'data'             => 'required|array',
            'data.pin'         => 'required|string',
            'data.scan'        => 'required|date',
            'data.verify'      => 'required|string',
            'data.status_scan' => 'required|string',
            'data.work_code'   => 'nullable|string',
            'data.photo_url'   => 'nullable|string',
        ]);

        $data = $payload['data'];

        // Mesin harus terdaftar & aktif di master mesin (menentukan cabang untuk pencocokan pin).
        $device = AttendanceDevice::where('cloud_id', $payload['cloud_id'])->where('is_active', true)->first();
        if (! $device) {
            return response()->json([
                'success'  => false,
                'trans_id' => $payload['trans_id'] ?? null,
                'message'  => "Mesin {$payload['cloud_id']} belum terdaftar / tidak aktif.",
            ]);
        }

        $record = AttendanceScanRecorder::record(
            $data['pin'], $data['scan'], $data['status_scan'], $data['photo_url'] ?? null, $device
        );

        if (! $record) {
            // Tetap balas 200 biar mesin tidak retry terus-menerus
            return response()->json([
                'success'  => false,
                'trans_id' => $payload['trans_id'] ?? null,
                'message'  => "Employee dengan pin {$data['pin']} tidak ditemukan.",
            ]);
        }

        return response()->json([
            'success'  => true,
            'message'  => 'data berhasil diterima',
            'trans_id' => $payload['trans_id'] ?? null,
            'data'     => [[
                'pin'         => $data['pin'],
                'scan_date'   => Carbon::parse($data['scan'])->format('Y-m-d H:i:s'),
                'verify'      => (int) $data['verify'],
                'status_scan' => (int) $data['status_scan'],
                'work_code'   => $data['work_code'] ?? null,
                'photo_url'   => $data['photo_url'] ?? null,
            ]],
        ]);
    }
}
