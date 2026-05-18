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
        Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->text('keterangan')->nullable();
            $table->double('jumlah_pengajuan')->nullable();
            $table->timestamps();

            $table->foreign('id_pencairan_anggaran', 'fk_rincian_pencairan')
                ->references('id')
                ->on('pengajuan_pencairan_anggarans')
                ->onDelete('cascade');

            $table->foreign('id_anggaran', 'fk_rincian_anggaran')
                ->references('id')
                ->on('anggaran_program_kerja')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rincian_item_pencairan_anggarans');
    }
};
