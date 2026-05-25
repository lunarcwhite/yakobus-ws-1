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
        Schema::create('kalender_akademik_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_kalender_akademik')->constrained('kalender_akademik')->cascadeOnDelete();
            $table->foreignId('id_program_kerja')->constrained('program_kerja')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kalender_akademik_program_kerja');
    }
};
