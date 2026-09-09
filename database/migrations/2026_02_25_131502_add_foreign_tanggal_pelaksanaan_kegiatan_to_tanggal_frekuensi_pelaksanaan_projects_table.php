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
        Schema::table('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->foreign('id_tanggal_pelaksanaan_kegiatan', 'tanggal_frekuensi_id_pelaksanaan_projects')->references('id')->on('tanggal_pelaksanaan_kegiatan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            try {
                $table->dropForeign('tanggal_frekuensi_id_pelaksanaan_projects');
            } catch (\Throwable $e) {
                try {
                    $table->dropForeign(['id_tanggal_pelaksanaan_kegiatan']);
                } catch (\Throwable $e2) {}
            }
        });
    }
};
