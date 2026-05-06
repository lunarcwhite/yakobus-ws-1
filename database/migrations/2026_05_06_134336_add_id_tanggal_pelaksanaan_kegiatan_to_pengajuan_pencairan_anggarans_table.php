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
        Schema::table('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable()->after('id_tgl_frekuensi');
            
            $table->foreign('id_tanggal_pelaksanaan_kegiatan', 'fk_pencairan_tgl_pelaksanaan')
                ->references('id')
                ->on('tanggal_pelaksanaan_kegiatan')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->dropForeign('fk_pencairan_tgl_pelaksanaan');
            $table->dropColumn('id_tanggal_pelaksanaan_kegiatan');
        });
    }
};
