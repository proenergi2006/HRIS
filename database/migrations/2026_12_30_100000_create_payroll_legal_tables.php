<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kalender libur nasional & cuti bersama (SKB 3 Menteri) — diisi/diperbarui HR tiap tahun.
        Schema::create('public_holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name', 150);
            $table->enum('type', ['national', 'collective_leave'])->default('national');
            $table->timestamps();
        });

        // Tarif BPJS per tahun (dan opsional per PT). company_id NULL = berlaku semua PT.
        Schema::create('bpjs_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->decimal('jht_employee', 5, 2)->default(2.00);
            $table->decimal('jht_company', 5, 2)->default(3.70);
            $table->decimal('jp_employee', 5, 2)->default(1.00);
            $table->decimal('jp_company', 5, 2)->default(2.00);
            $table->unsignedBigInteger('jp_wage_cap')->default(10547400);   // batas upah JP — naik tiap Maret
            $table->decimal('jkk_company', 5, 2)->default(0.24);            // 0.24 / 0.54 / 0.89 / 1.27 / 1.74 sesuai kelas risiko
            $table->decimal('jkm_company', 5, 2)->default(0.30);
            $table->decimal('kes_employee', 5, 2)->default(1.00);
            $table->decimal('kes_company', 5, 2)->default(4.00);
            $table->unsignedBigInteger('kes_wage_cap')->default(12000000);
            $table->unsignedBigInteger('min_wage')->nullable();             // UMK/UMP acuan untuk pengecekan
            $table->timestamps();
            $table->unique(['company_id', 'year']);
        });

        Schema::create('payroll_settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->string('value', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_settings');
        Schema::dropIfExists('bpjs_rates');
        Schema::dropIfExists('public_holidays');
    }
};
