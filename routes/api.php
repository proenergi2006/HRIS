<?php

use App\Http\Controllers\Api\AttendanceWebhookController;
use Illuminate\Support\Facades\Route;

// Webhook mesin absensi Fingerspot (tanpa auth sesi; amankan dengan FINGERSPOT_WEBHOOK_SECRET)
Route::post('/attendance/webhook', [AttendanceWebhookController::class, 'store'])
    ->middleware('throttle:120,1')
    ->name('api.attendance.webhook');
