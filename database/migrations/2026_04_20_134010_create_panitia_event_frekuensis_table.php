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
        Schema::create('panitia_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_peran_panitia')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('tugas');
            $table->timestamps();

            $table->foreign('id_peran_panitia')->references('id')->on('peran_panitias')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_tgl_frekuensi')->references('id')->on('tanggal_frekuensi_pelaksanaan_projects')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('panitia_event_frekuensis');
    }
};
