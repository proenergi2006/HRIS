<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // photo_url = foto scan masuk; check_out_photo_url = foto scan pulang
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->string('check_out_photo_url', 500)->nullable()->after('photo_url');
        });
    }

    public function down(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropColumn('check_out_photo_url');
        });
    }
};
