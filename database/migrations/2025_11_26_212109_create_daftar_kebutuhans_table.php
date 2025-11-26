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
        Schema::create('daftar_kebutuhans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_penyedia_kebutuhan')->nullable();
            $table->unsignedBigInteger('id_klasifikasi_kebutuhan')->nullable();
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->string('kebutuhan')->nullable();
            $table->integer('jumlah')->nullable();
            $table->date('tanggal_mulai_dibutuhkan')->nullable();
            $table->date('tanggal_selesai_dibutuhkan')->nullable();
            $table->string('keterangan')->nullable();
            $table->string('kategori')->nullable();
            $table->string('aktivitas')->nullable();
            $table->string('kelompok')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daftar_kebutuhans');
    }
};
