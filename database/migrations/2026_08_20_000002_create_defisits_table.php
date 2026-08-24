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
        Schema::create('defisits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_defisit')->nullable();
            $table->tinyInteger('jenis_pembayaran')->nullable();
            $table->date('tanggal_pembayaran')->nullable();
            $table->unsignedBigInteger('id_bukti_pengeluaran')->nullable();
            $table->string('sumber_defisit')->default('lpj');
            $table->string('no_lpj')->nullable();
            $table->timestamps();

            $table->foreign('id_tanggal_frekuensi_pelaksanaan_project', 'fk_defisits_tgl_frek_proj')
                ->references('id')
                ->on('tanggal_frekuensi_pelaksanaan_projects')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_pengajuan_pencairan_anggaran', 'fk_defisits_pencairan_anggaran')
                ->references('id')
                ->on('pengajuan_pencairan_anggarans')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_bukti_pengeluaran', 'fk_defisits_bukti_pengeluaran')
                ->references('id')
                ->on('bukti_pengeluarans')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('defisits');
    }
};
