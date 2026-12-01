<?php

use App\Models\Approval\ApprovalWorkflow;
use App\Models\Company;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengajuan izin datang siang / pulang cepat (self-service + approval atasan).
     * type=datang_siang: permit_time = datang paling lambat (batas terlambat).
     * type=pulang_cepat: permit_time = pulang paling cepat (batas pulang cepat).
     */
    public function up(): void
    {
        Schema::create('attendance_permits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('date');
            $table->string('type', 20)->default('datang_siang'); // datang_siang | pulang_cepat
            $table->time('permit_time');
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('draft');    // draft/pending/approved/rejected/cancelled
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'date']);
        });

        // Workflow default per PT: atasan langsung (HR bisa ubah di Pengaturan Approval).
        foreach (Company::all() as $company) {
            $wf = ApprovalWorkflow::firstOrCreate(
                ['company_id' => $company->id, 'transaction_type' => 'attendance_permit'],
                ['name' => 'Pengajuan Izin Datang / Pulang', 'is_active' => true],
            );
            if (! $wf->steps()->exists()) {
                $wf->steps()->create(['step_order' => 1, 'approver_type' => 'direct_manager', 'is_active' => true]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_permits');
    }
};
