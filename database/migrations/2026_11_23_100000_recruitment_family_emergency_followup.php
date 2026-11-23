<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Form Recruitment tahap awal (feedback HR Nov 2026):
     *  - Data keluarga kandidat (format HR: Ayah, Ibu, Anak ke-N termasuk diri sendiri, Pasangan, Anak).
     *  - Kontak darurat ke-2 kandidat (wajib 2 sejak tahap interview).
     *  - Kolom tambahan di employee_family_members supaya data keluarga ikut terbawa saat konversi.
     *  - Form lanjutan (link ber-token) untuk karyawan hasil konversi: lengkapi data + upload dokumen.
     */
    public function up(): void
    {
        Schema::create('candidate_family_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('relation', 20);                 // father | mother | sibling | spouse | child
            $table->unsignedTinyInteger('sequence')->default(1); // anak ke-N (sibling/child)
            $table->string('name', 150);
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->char('gender', 1)->nullable();          // L | P
            $table->string('education', 50)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->timestamps();
        });

        Schema::table('candidate_preemployment', function (Blueprint $table) {
            $table->string('emergency_contact2_name', 120)->nullable();
            $table->string('emergency_contact2_relation', 60)->nullable();
            $table->string('emergency_contact2_phone', 30)->nullable();
        });

        Schema::table('employee_family_members', function (Blueprint $table) {
            $table->unsignedTinyInteger('sequence')->nullable()->after('relation');
            $table->string('birth_place', 100)->nullable()->after('name');
            $table->char('gender', 1)->nullable()->after('birth_date');
            $table->string('education', 50)->nullable()->after('gender');
            $table->string('occupation', 100)->nullable()->after('education');
        });

        Schema::create('employee_followup_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->dateTime('expires_at');
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_followup_forms');

        Schema::table('employee_family_members', function (Blueprint $table) {
            $table->dropColumn(['sequence', 'birth_place', 'gender', 'education', 'occupation']);
        });

        Schema::table('candidate_preemployment', function (Blueprint $table) {
            $table->dropColumn(['emergency_contact2_name', 'emergency_contact2_relation', 'emergency_contact2_phone']);
        });

        Schema::dropIfExists('candidate_family_members');
    }
};
