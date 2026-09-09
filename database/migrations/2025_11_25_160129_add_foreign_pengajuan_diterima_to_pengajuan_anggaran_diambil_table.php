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
            $table->foreign('id_pengajuan_anggaran_diterima', 'paad_ipad_foreign')->references('id')->on('pengajuan_anggaran_diterima')->onDelete('restrict')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajuan_anggaran_diambil', function (Blueprint $table) {
            try {
                $table->dropForeign('paad_ipad_foreign');
            } catch (\Throwable $e) {
                try {
                    $table->dropForeign(['id_pengajuan_anggaran_diterima']);
                } catch (\Throwable $e2) {}
            }
        });
    }
};
