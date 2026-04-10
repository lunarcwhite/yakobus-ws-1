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
        Schema::table('tanggal_pelaksanaan_kegiatan_desains', function (Blueprint $table) {
            $table->foreign('id_program_kerja')->references('id')->on('program_kerja')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_tgl_event')->references('id')->on('tanggal_pelaksanaan_kegiatan')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tanggal_pelaksanaan_kegiatan_desains', function (Blueprint $table) {
            $table->dropForeign([
                'id_program_kerja'
            ]);

            $table->dropForeign([
                'id_tgl_event'
            ]);
        });
    }
};
