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
        Schema::table('join_tanggal_pelaksanaan_kegiatans', function (Blueprint $table) {
            $table->foreign('id_event_1')->references('id')->on('tanggal_pelaksanaan_kegiatan')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('id_event_2')->references('id')->on('tanggal_pelaksanaan_kegiatan')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('join_tanggal_pelaksanaan_kegiatans', function (Blueprint $table) {
            $table->dropForeign([
                'id_event_1',
            ]);
            $table->dropForeign([
                'id_event_2',
            ]);
        });
    }
};
