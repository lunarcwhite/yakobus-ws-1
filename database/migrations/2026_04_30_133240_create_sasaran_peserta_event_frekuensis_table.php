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
        Schema::create('sasaran_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event_frekuensi')->nullable();
            $table->integer('jumlah_peserta')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->unsignedBigInteger('id_satuan_peserta')->nullable();
            $table->timestamps();

            $table->foreign('id_tgl_event_frekuensi')->references('id')->on('tanggal_frekuensi_pelaksanaan_projects')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_jenjang')->references('id')->on('jenjang')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_satuan_peserta')->references('id')->on('satuan_peserta')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sasaran_peserta_event_frekuensis');
    }
};
