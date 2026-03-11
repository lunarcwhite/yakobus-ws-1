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
        Schema::create('penjadwalan_efektif_kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_penjadwalan_efektif')->nullable();
            $table->unsignedBigInteger('id_penjadwalan_kelas')->nullable();
            $table->integer('durasi_jp')->nullable();
            $table->time('jam_mulai_sekolah')->nullable();
            $table->time('jam_selesai_sekolah')->nullable();
            $table->time('jam_efektif_mulai_pembelajaran')->nullable();
            $table->time('jam_efektif_selesai_pembelajaran')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penjadwalan_efektif_kelas');
    }
};
