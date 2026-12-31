<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pulse_checks')) {
            Schema::create('pulse_checks', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id');
                $t->unsignedBigInteger('company_id')->nullable();
                $t->date('week');                 // Senin minggu tsb
                $t->unsignedTinyInteger('score'); // 1-5
                $t->timestamps();
                $t->unique(['user_id', 'week']);
                $t->index(['week', 'company_id']);
            });
        }
        if (! Schema::hasTable('policy_documents')) {
            Schema::create('policy_documents', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('company_id')->nullable();
                $t->string('title', 200);
                $t->string('category', 30)->default('sop');
                $t->text('description')->nullable();
                $t->unsignedInteger('version')->default(1);
                $t->string('file_path', 500);
                $t->string('original_name', 255);
                $t->boolean('is_active')->default(true);
                $t->unsignedBigInteger('created_by_user_id')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('policy_acks')) {
            Schema::create('policy_acks', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('policy_document_id');
                $t->unsignedBigInteger('user_id');
                $t->unsignedInteger('version');
                $t->timestamp('acked_at')->nullable();
                $t->unique(['policy_document_id', 'user_id', 'version'], 'policy_acks_unique');
            });
        }
        if (! Schema::hasTable('feedbacks')) {
            Schema::create('feedbacks', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id');
                $t->string('type', 20)->default('saran');   // bug | saran | lainnya
                $t->string('url', 500)->nullable();
                $t->text('message');
                $t->string('status', 20)->default('baru');  // baru | ditangani | selesai
                $t->string('user_agent', 255)->nullable();
                $t->timestamps();
                $t->index('status');
            });
        }
    }

    public function down(): void
    {
        foreach (['feedbacks', 'policy_acks', 'policy_documents', 'pulse_checks'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
