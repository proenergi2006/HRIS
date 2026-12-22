<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            // Referensi ke master SYOP (database lama, tanpa FK lintas database).
            $table->unsignedBigInteger('syop_transportir_id')->nullable();
            $table->unsignedBigInteger('syop_sopir_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['syop_transportir_id', 'syop_sopir_id']);
        });
    }
};
