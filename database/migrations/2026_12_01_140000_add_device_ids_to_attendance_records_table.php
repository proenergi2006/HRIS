<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->unsignedBigInteger('check_in_device_id')->nullable()->after('check_out_photo_url');
            $table->unsignedBigInteger('check_out_device_id')->nullable()->after('check_in_device_id');
        });
    }

    public function down(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropColumn(['check_in_device_id', 'check_out_device_id']);
        });
    }
};
