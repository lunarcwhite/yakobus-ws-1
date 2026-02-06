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
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kelas');
            $table->tinyInteger('jumlah_jp_per_minggu')->nullable();
            $table->tinyInteger('durasi_per_jp')->nullable();
            $table->time('jam_mulai_sekolah')->nullable();
            $table->time('jam_selesai_sekolah')->nullable();
            $table->time('jam_efektif_mulai_pembelajaran')->nullable();
            $table->time('jam_efektif_selesai_pembelajaran')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
