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
        Schema::table('sasaran_peserta_program_kerja_desains', function (Blueprint $table) {
            $table->foreign('id_tgl_event')->references('id')->on('tanggal_pelaksanaan_kegiatan_desains')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_jenjang')->references('id')->on('jenjang')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('id_satuan_peserta')->references('id')->on('satuan_peserta')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sasaran_peserta_program_kerja_desains', function (Blueprint $table) {
            $table->dropForeign([
                'id_tgl_event'
            ]);
            $table->dropForeign([
                'id_jenjang'
            ]);
            $table->dropForeign([
                'id_satuan_peserta'
            ]);
        });
    }
};
