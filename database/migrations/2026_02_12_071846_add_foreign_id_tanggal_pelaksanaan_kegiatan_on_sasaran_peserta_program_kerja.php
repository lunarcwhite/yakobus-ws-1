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
        Schema::table('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->foreign('id_tgl_event')->references('id')->on('tanggal_pelaksanaan_kegiatan')->onUpdate('cascade')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->dropForeign(['id_tgl_event']);
        });
    }
};
