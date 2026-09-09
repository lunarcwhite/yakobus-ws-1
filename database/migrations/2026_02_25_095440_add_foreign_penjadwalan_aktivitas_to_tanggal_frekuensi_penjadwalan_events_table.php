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
        Schema::table('tanggal_frekuensi_penjadwalan_events', function (Blueprint $table) {
            $table->foreign('id_penjadwalan_aktivitas', 'tanggal_freq_penjadwalan_aktivitas_foreign')->references('id')->on('pj_activities')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tanggal_frekuensi_penjadwalan_events', function (Blueprint $table) {
            try {
                $table->dropForeign('tanggal_freq_penjadwalan_aktivitas_foreign');
            } catch (\Throwable $e) {
                try {
                    $table->dropForeign(['id_penjadwalan_aktivitas']);
                } catch (\Throwable $e2) {}
            }
        });
    }
};
