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
        Schema::create('kebutuhan_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_original')->nullable();
            $table->string('penyedia_kebutuhan')->nullable();
            $table->date('tanggal_mulai_dibutuhkan')->nullable();
            $table->timestamps();

            $table->foreign('id_tgl_frekuensi', 'fk_kebutuhan_frekuensi_persiapan_tgl')
                ->references('id')->on('tanggal_frekuensi_pelaksanaan_projects')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_original', 'fk_kebutuhan_frekuensi_persiapan_orig')
                ->references('id')->on('kebutuhan_event_frekuensis')
                ->nullOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kebutuhan_event_frekuensi_persiapans');
    }
};
