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
        Schema::create('aktor_sdm_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->string('sumber')->nullable();
            $table->unsignedBigInteger('id_daftar_sdm_bukan_panitia')->nullable();
            $table->timestamps();

            $table->foreign('id_daftar_sdm_bukan_panitia')->references('id')->on('daftar_sdm_event_frekuensis')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aktor_sdm_event_frekuensis');
    }
};
