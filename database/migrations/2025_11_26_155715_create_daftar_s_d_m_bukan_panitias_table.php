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
        Schema::create('daftar_sdm_bukan_panitias', function (Blueprint $table) {
            $table->id();
            $table->string('peran')->nullable();
            $table->string('tugas')->nullable();
            $table->unsignedBigInteger('id_employee');
            $table->unsignedBigInteger('id_program_kerja');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daftar_sdm_bukan_panitias');
    }
};
