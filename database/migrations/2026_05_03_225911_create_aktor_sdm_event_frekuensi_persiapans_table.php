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
        Schema::create('aktor_sdm_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_daftar_sdm_frekuensi_persiapan')->nullable();
            $table->string('nama')->nullable();
            $table->string('sumber')->nullable();
            $table->timestamps();

            $table->foreign('id_daftar_sdm_frekuensi_persiapan', 'fk_aktor_sdm_persiapan')
                ->references('id')->on('daftar_sdm_event_frekuensi_persiapans')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aktor_sdm_event_frekuensi_persiapans');
    }
};
