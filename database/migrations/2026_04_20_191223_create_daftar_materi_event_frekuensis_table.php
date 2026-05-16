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
        Schema::create('daftar_materi_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->text('keterangan')->nullable();
            $table->text('materi')->nullable();
            $table->text('deskripsi')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_output_outcome')->nullable();
            $table->timestamps();

            $table->foreign('id_tgl_frekuensi')->references('id')->on('tanggal_frekuensi_pelaksanaan_projects')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_output_outcome')->references('id')->on('output_outcome')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daftar_materi_event_frekuensis');
    }
};
