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
        Schema::table('kelas', function (Blueprint $table) {
            $table->dropColumn('jumlah_jp_per_minggu');
            $table->dropColumn('durasi_per_jp');
            $table->dropColumn('jam_mulai_sekolah');
            $table->dropColumn('jam_selesai_sekolah');
            $table->dropColumn('jam_efektif_mulai_pembelajaran');
            $table->dropColumn('jam_efektif_selesai_pembelajaran');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            $table->tinyInteger('jumlah_jp_per_minggu')->nullable();
            $table->tinyInteger('durasi_per_jp')->nullable();
            $table->time('jam_mulai_sekolah')->nullable();
            $table->time('jam_selesai_sekolah')->nullable();
            $table->time('jam_efektif_mulai_pembelajaran')->nullable();
            $table->time('jam_efektif_selesai_pembelajaran')->nullable();
        });
    }
};
