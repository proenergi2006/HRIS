<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'calendar_token')) {
            Schema::table('users', function (Blueprint $t) {
                $t->string('calendar_token', 64)->nullable()->unique()->after('remember_token');
            });
        }

        Schema::create('hr_tickets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('category', 30);
            $t->string('subject', 160);
            $t->text('body');
            $t->string('status', 20)->default('open'); // open|in_progress|resolved|closed
            $t->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('due_at')->nullable();
            $t->dateTime('resolved_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'created_at']);
        });

        Schema::create('hr_ticket_replies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('hr_ticket_id')->constrained('hr_tickets')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('body');
            $t->boolean('is_internal')->default(false);
            $t->timestamps();
        });

        Schema::create('employee_certifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $t->string('category', 20)->default('lainnya'); // k3|profesi|teknis|mcu|bahasa|lainnya
            $t->string('name', 160);
            $t->string('issuer', 160)->nullable();
            $t->string('credential_no', 100)->nullable();
            $t->date('issued_at')->nullable();
            $t->date('expires_at')->nullable();
            $t->string('file_path')->nullable();
            $t->string('file_name')->nullable();
            $t->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_certifications');
        Schema::dropIfExists('hr_ticket_replies');
        Schema::dropIfExists('hr_tickets');
        if (Schema::hasColumn('users', 'calendar_token')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('calendar_token'));
        }
    }
};
