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
        Schema::table('peserta_events', function (Blueprint $table) {
            $table->foreign('id_tanggal_pelaksanaan_kegiatan')->references('id')->on('tanggal_pelaksanaan_kegiatan')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('id_internal_eksternal')->references('id')->on('internal_eksternals')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('id_kategori_aktor')->references('id')->on('kategori_aktors')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('peserta_events', function (Blueprint $table) {
            $table->dropForeign([
                'id_tanggal_pelaksanaan_kegiatan'
            ]);
            $table->dropForeign([
                'id_internal_eksternal'
            ]);
            $table->dropForeign([
                'id_kategori_aktor'
            ]);
        });
    }
};
