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
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->string('keterangan_kebutuhan_anggaran')->nullable();
            $table->float('jumlah_pengajuan_pencairan_anggaran')->nullable();
            $table->date('tanggal_dibutuhkan')->nullable();
            $table->enum('jenis_pencairan_anggaran', ['Transfer Langsung', 'Transfer PIC', 'Cash'])->default('Transfer Langsung');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan_pencairan_anggarans');
    }
};
