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
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->text('latar_belakang_kebutuhan_isu')->nullable();
            $table->text('latar_belakang_konteks')->nullable();
            $table->date('tanggal_mulai_rentang_program')->nullable();
            $table->date('tanggal_selesai_rentang_program')->nullable();
            $table->string('kriteria_sasaran_peserta', 125)->nullable();
            $table->text('keterangan')->nullable()->nullable();
            $table->integer('status_approval')->default(0)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('program_kerja');
    }
};
