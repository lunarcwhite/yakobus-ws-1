<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('kalender_akademik_program_kerja', function (Blueprint $table) {
            $table->string('custom_name')->nullable();
            $table->json('hidden_events')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kalender_akademik_program_kerja', function (Blueprint $table) {
            $table->dropColumn(['custom_name', 'hidden_events']);
        });
    }
};
