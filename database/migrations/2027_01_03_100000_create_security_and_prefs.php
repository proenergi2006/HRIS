<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'last_login_at')) {
            Schema::table('users', function (Blueprint $t) {
                $t->timestamp('last_login_at')->nullable();
                $t->string('last_login_ip', 45)->nullable();
                $t->string('last_login_agent', 255)->nullable();
                $t->timestamp('prev_login_at')->nullable();
                $t->string('prev_login_ip', 45)->nullable();
                $t->string('prev_login_agent', 255)->nullable();
            });
        }
        if (! Schema::hasTable('user_notification_prefs')) {
            Schema::create('user_notification_prefs', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id');
                $t->string('category', 30);
                $t->boolean('enabled')->default(true);
                $t->timestamps();
                $t->unique(['user_id', 'category']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notification_prefs');
        if (Schema::hasColumn('users', 'last_login_at')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['last_login_at', 'last_login_ip', 'last_login_agent', 'prev_login_at', 'prev_login_ip', 'prev_login_agent']));
        }
    }
};
