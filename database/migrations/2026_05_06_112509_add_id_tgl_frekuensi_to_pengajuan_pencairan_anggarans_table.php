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
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable()->after('id');
            
            $table->foreign('id_tgl_frekuensi', 'fk_pencairan_tgl_frekuensi')
                ->references('id')
                ->on('tanggal_frekuensi_pelaksanaan_projects')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->dropForeign('fk_pencairan_tgl_frekuensi');
            $table->dropColumn('id_tgl_frekuensi');
        });
    }
};
