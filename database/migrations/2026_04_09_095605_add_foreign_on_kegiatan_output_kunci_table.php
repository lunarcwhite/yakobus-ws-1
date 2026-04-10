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
        Schema::table('kegiatan_output_kuncis', function (Blueprint $table) {
            $table->foreign('id_tgl_event')->references('id')->on('tanggal_pelaksanaan_kegiatan')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('id_output_outcome')->references('id')->on('output_outcome')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kegiatan_output_kuncis', function (Blueprint $table) {
            $table->dropForeign([
                'id_tgl_event'
            ]);
            $table->dropForeign([
                'id_output_outcome'
            ]);
        });
    }
};
