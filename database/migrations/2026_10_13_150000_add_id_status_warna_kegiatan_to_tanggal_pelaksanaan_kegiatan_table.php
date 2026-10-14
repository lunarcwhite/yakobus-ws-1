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
        Schema::table('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->unsignedBigInteger('id_status_warna_kegiatan')->nullable();
            $table->foreign('id_status_warna_kegiatan')
                ->references('id')
                ->on('status_warna_kegiatans')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->dropForeign(['id_status_warna_kegiatan']);
            $table->dropColumn(['id_status_warna_kegiatan']);
        });
    }
};
