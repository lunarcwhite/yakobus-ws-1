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
            $table->dropForeign(['id_program_kerja']);
            $table->dropForeign(['id_tgl_event']);

            $table->foreign('id_program_kerja')
                ->references('id')
                ->on('program_kerja')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreign('id_tgl_event')
                ->references('id')
                ->on('tanggal_pelaksanaan_kegiatan')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->dropForeign(['id_program_kerja']);
            $table->dropForeign(['id_tgl_event']);

            $table->foreign('id_program_kerja')
                ->references('id')
                ->on('program_kerja')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreign('id_tgl_event')
                ->references('id')
                ->on('tanggal_pelaksanaan_kegiatan')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }
};
