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
        Schema::create('daftar_sdm_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_original')->nullable();
            $table->string('peran')->nullable();
            $table->text('tugas')->nullable();
            $table->timestamps();

            $table->foreign('id_tgl_frekuensi', 'fk_sdm_frekuensi_persiapan_tgl')
                ->references('id')->on('tanggal_frekuensi_pelaksanaan_projects')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_original', 'fk_sdm_frekuensi_persiapan_orig')
                ->references('id')->on('daftar_sdm_event_frekuensis')
                ->nullOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daftar_sdm_event_frekuensi_persiapans');
    }
};
