<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Master mesin absensi (Fingerspot). Satu cabang boleh punya beberapa mesin;
        // pin (finger_id) karyawan unik per CABANG, jadi semua mesin satu cabang berbagi pin.
        Schema::create('attendance_devices', function (Blueprint $table) {
            $table->id();
            $table->string('cloud_id', 50)->unique();
            $table->string('name', 100);
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('timezone', 40)->default('Asia/Jakarta'); // Asia/Jakarta=WIB, Asia/Makassar=WITA, Asia/Jayapura=WIT
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Daftarkan mesin dari .env supaya webhook yang sudah berjalan tidak terputus.
        if ($cloud = config('services.fingerspot.cloud_id')) {
            DB::table('attendance_devices')->insert([
                'cloud_id' => $cloud, 'name' => 'Mesin Absensi', 'timezone' => 'Asia/Jakarta',
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_devices');
    }
};
