<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_ticket_macros', function (Blueprint $t) {
            $t->id();
            $t->string('title', 120);
            $t->text('body');
            $t->string('category', 30)->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('hr_ticket_rules', function (Blueprint $t) {
            $t->id();
            $t->string('category', 30)->unique();
            $t->foreignId('assigned_to_user_id')->constrained('users')->cascadeOnDelete();
            $t->timestamps();
        });

        Schema::create('bulk_nudges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('audience', 40);
            $t->string('title', 160);
            $t->text('message');
            $t->unsignedInteger('recipient_count')->default(0);
            $t->json('recipient_names')->nullable();
            $t->timestamps();
        });

        Schema::create('scheduled_reports', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('report_key', 40);
            $t->string('frequency', 10)->default('weekly'); // weekly|monthly
            $t->unsignedTinyInteger('day')->default(1);      // weekly: 1=Senin..7=Minggu; monthly: 1..28
            $t->text('recipients');
            $t->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('is_active')->default(true);
            $t->dateTime('last_sent_at')->nullable();
            $t->string('last_status', 160)->nullable();
            $t->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        if (! Schema::hasColumn('announcements', 'notified_at')) {
            Schema::table('announcements', fn (Blueprint $t) => $t->dateTime('notified_at')->nullable()->after('expires_at'));
            // Pengumuman lama dianggap sudah diberitahukan agar tidak membanjiri notifikasi.
            DB::table('announcements')->update(['notified_at' => now()]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('announcements', 'notified_at')) {
            Schema::table('announcements', fn (Blueprint $t) => $t->dropColumn('notified_at'));
        }
        Schema::dropIfExists('scheduled_reports');
        Schema::dropIfExists('bulk_nudges');
        Schema::dropIfExists('hr_ticket_rules');
        Schema::dropIfExists('hr_ticket_macros');
    }
};
