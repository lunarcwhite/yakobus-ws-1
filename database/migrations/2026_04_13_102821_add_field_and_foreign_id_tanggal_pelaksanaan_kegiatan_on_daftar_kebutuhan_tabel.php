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
        Schema::table('daftar_kebutuhans', function (Blueprint $table) {
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->foreign('id_tanggal_pelaksanaan_kegiatan')->references('id')->on('tanggal_pelaksanaan_kegiatan')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('daftar_kebutuhans') && Schema::hasColumn('daftar_kebutuhans', 'id_tanggal_pelaksanaan_kegiatan')) {
            Schema::table('daftar_kebutuhans', function (Blueprint $table) {
                try {
                    $table->dropForeign([
                        'id_tanggal_pelaksanaan_kegiatan'
                    ]);
                } catch (\Throwable $e) {}

                $table->dropColumn('id_tanggal_pelaksanaan_kegiatan');
            });
        }
    }
};
