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
        Schema::table('pengajuan_anggaran_diterima', function (Blueprint $table) {
            $table->foreign('id_pengajuan_pencairan_anggaran', 'pad_ippa_foreign')->references('id')->on('pengajuan_pencairan_anggarans')->onDelete('restrict')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajuan_anggaran_diterima', function (Blueprint $table) {
            try {
                $table->dropForeign('pad_ippa_foreign');
            } catch (\Throwable $e) {
                try {
                    $table->dropForeign(['id_pengajuan_pencairan_anggaran']);
                } catch (\Throwable $e2) {}
            }
        });
    }
};
