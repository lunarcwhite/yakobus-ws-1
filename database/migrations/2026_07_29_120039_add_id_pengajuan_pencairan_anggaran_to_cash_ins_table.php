<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah FK id_pengajuan_pencairan_anggaran ke cash_ins supaya
     * pengembalian sisa pencairan (sumber_pengembalian='pencairan')
     * traceable per-pencairan, tidak hanya per-frekuensi.
     */
    public function up(): void
    {
        Schema::table('cash_ins', function (Blueprint $table) {
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')
                ->nullable()
                ->after('id_tanggal_frekuensi_pelaksanaan_project');

            $table->foreign('id_pengajuan_pencairan_anggaran', 'fk_cash_ins_pencairan')
                ->references('id')
                ->on('pengajuan_pencairan_anggarans')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('cash_ins', function (Blueprint $table) {
            $table->dropForeign('fk_cash_ins_pencairan');
            $table->dropColumn('id_pengajuan_pencairan_anggaran');
        });
    }
};
