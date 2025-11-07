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
            $table->unsignedBigInteger('id_tahun_pelajaran');
            $table->unsignedBigInteger('id_bidang');
            $table->unsignedBigInteger('id_organization');
            $table->string('kode_program_kerja');
            $table->string('nama_program_kerja');
            $table->text('latar_belakang_kebutuhan_isu');
            $table->text('latar_belakang_konteks');
            $table->date('tanggal_mulai_rentang_program');
            $table->date('tanggal_selesai_rentang_program');
            $table->string('kriteria_sasaran_peserta', 125);
            $table->text('keterangan')->nullable();
            $table->integer('status_approval')->default(0);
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
