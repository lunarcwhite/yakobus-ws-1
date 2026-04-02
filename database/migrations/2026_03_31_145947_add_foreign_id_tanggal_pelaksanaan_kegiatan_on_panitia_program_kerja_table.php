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
        Schema::table('panitia_program_kerjas', function (Blueprint $table) {
            $table->foreign('id_tanggal_pelaksanaan_kegiatan')->references('id')->on('tanggal_pelaksanaan_kegiatan')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('panitia_program_kerjas', function (Blueprint $table) {
            $table->dropForeign([
                'id_tanggal_pelaksanaan_kegiatan'
            ]);
        });
    }
};
