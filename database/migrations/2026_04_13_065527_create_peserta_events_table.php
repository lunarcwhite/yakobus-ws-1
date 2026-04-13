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
        Schema::create('peserta_events', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->string('kelompok')->nullable();
            $table->string('keterangan')->nullable();
            $table->tinyInteger('status_kehadiran')->default(0);

            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_internal_eksternal')->nullable();
            $table->unsignedBigInteger('id_kategori_aktor')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('peserta_events');
    }
};
