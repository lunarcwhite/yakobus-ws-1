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
        Schema::dropIfExists('rundown_events');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('rundown_events', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->nullable();
            $table->string('sesi')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->unsignedBigInteger('id_daftar_materi')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->text('aktivitas')->nullable();
            $table->string('PIC')->nullable();
            $table->string('lokasi')->nullable();
            $table->string('keterangan')->nullable();
            $table->string('kelompok')->nullable();
            $table->timestamps();

            $table->foreign('id_daftar_materi')->references('id')->on('daftar_materis')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_tanggal_pelaksanaan_kegiatan')->references('id')->on('tanggal_pelaksanaan_kegiatan')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }
};
