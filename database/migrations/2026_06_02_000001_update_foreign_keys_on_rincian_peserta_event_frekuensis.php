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
        Schema::table('rincian_peserta_event_frekuensis', function (Blueprint $table) {
            // Drop existing foreign keys
            try {
                $table->dropForeign(['id_kategori_aktor']);
            } catch (\Exception $e) {
                // ignore
            }
            try {
                $table->dropForeign(['id_tgl_frekuensi']);
            } catch (\Exception $e) {
                // ignore
            }

            // Re-add foreign keys with cascade
            $table->foreign('id_kategori_aktor')
                ->references('id')
                ->on('kategori_aktors')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreign('id_tgl_frekuensi')
                ->references('id')
                ->on('tanggal_frekuensi_pelaksanaan_projects')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rincian_peserta_event_frekuensis', function (Blueprint $table) {
            // Drop cascade foreign keys
            try {
                $table->dropForeign(['id_kategori_aktor']);
            } catch (\Exception $e) {
                // ignore
            }
            try {
                $table->dropForeign(['id_tgl_frekuensi']);
            } catch (\Exception $e) {
                // ignore
            }

            // Re-add original foreign keys
            $table->foreign('id_kategori_aktor')
                ->references('id')
                ->on('kategori_aktors');

            $table->foreign('id_tgl_frekuensi')
                ->references('id')
                ->on('tanggal_frekuensi_pelaksanaan_projects');
        });
    }
};
