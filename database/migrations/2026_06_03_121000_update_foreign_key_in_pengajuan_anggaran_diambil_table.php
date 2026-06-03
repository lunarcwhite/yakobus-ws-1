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
        Schema::table('pengajuan_anggaran_diambil', function (Blueprint $table) {
            $table->dropForeign('paad_ippa_foreign');
            $table->foreign('id_pengajuan_pencairan_anggaran', 'paad_ippa_foreign')
                ->references('id')
                ->on('pengajuan_pencairan_anggarans')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajuan_anggaran_diambil', function (Blueprint $table) {
            $table->dropForeign('paad_ippa_foreign');
            $table->foreign('id_pengajuan_pencairan_anggaran', 'paad_ippa_foreign')
                ->references('id')
                ->on('pengajuan_pencairan_anggarans')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });
    }
};
