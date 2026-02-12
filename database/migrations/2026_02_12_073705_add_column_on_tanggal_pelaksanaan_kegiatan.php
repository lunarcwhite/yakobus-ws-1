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
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->boolean('pelaksanaan_termasuk_hari_weekend')->default(false);
            $table->tinyInteger('frekuensi')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->dropColumn([
                'tanggal_mulai_kegiatan',
                'tanggal_selesai_kegiatan',
                'jam_mulai',
                'jam_selesai',
                'pelaksanaan_termasuk_hari_weekend',
                'frekuensi'
            ]);
        });
    }
};
