<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reactions')) {
            return;
        }
        Schema::create('reactions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('target_type', 20);   // announcement | kudos
            $t->unsignedBigInteger('target_id');
            $t->string('emoji', 10);
            $t->timestamps();
            $t->unique(['user_id', 'target_type', 'target_id', 'emoji'], 'reactions_unique');
            $t->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reactions');
    }
};
