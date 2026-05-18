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
        Schema::table('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->renameColumn('id_tanggal_pelaksanaan_kegiatan', 'id_tgl_event');
            $table->foreign('id_tgl_event')->references('id')->on('tanggal_pelaksanaan_kegiatan')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->dropForeign([
                'id_tgl_event'
            ]);
            $table->renameColumn('id_tgl_event', 'id_tanggal_pelaksanaan_kegiatan');
        });
    }
};
