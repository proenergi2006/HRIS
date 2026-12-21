<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Form lamaran (feedback HR Des 2026): penjamin, alasan keluar, dan referensi kontak
     * (nama + no. telepon) di perusahaan lama. Ikut terbawa ke karyawan saat konversi.
     */
    public function up(): void
    {
        Schema::table('candidate_experiences', function (Blueprint $table) {
            $table->string('reason_for_leaving', 255)->nullable();
            $table->string('reference_name', 120)->nullable();
            $table->string('reference_phone', 30)->nullable();
        });

        Schema::table('employee_work_experiences', function (Blueprint $table) {
            $table->string('reason_for_leaving', 255)->nullable();
            $table->string('reference_name', 120)->nullable();
            $table->string('reference_phone', 30)->nullable();
        });

        foreach (['candidate_preemployment', 'employees'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->string('guarantor_name', 120)->nullable();
                $table->string('guarantor_relation', 60)->nullable();
                $table->string('guarantor_phone', 30)->nullable();
                $table->string('guarantor_address', 255)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['candidate_experiences', 'employee_work_experiences'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn(['reason_for_leaving', 'reference_name', 'reference_phone']));
        }
        foreach (['candidate_preemployment', 'employees'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn(['guarantor_name', 'guarantor_relation', 'guarantor_phone', 'guarantor_address']));
        }
    }
};
