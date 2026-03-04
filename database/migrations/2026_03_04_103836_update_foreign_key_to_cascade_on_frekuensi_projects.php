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

            $table->dropForeign('tanggal_frekuensi_id_pelaksanaan_projects');

            $table->foreign('id_tanggal_pelaksanaan_kegiatan', 'tanggal_frekuensi_id_pelaksanaan_projects')
                ->references('id')
                ->on('tanggal_pelaksanaan_kegiatan')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            // 1. Drop the cascading foreign key
            $table->dropForeign('tanggal_frekuensi_id_pelaksanaan_projects');

            // 2. Revert back to the original restricted behavior (without cascade)
            $table->foreign('id_tanggal_pelaksanaan_kegiatan', 'tanggal_frekuensi_id_pelaksanaan_projects')
                ->references('id')
                ->on('tanggal_pelaksanaan_kegiatan');
        });
    }
};
