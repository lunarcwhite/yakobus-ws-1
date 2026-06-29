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
        // 1. Drop foreign keys and columns referencing `bulan_pelaporan_lpj`
        Schema::table('approval_lpj', function (Blueprint $table) {
            $table->dropForeign(['id_bulan_pelaporan_lpj']);
            $table->dropColumn('id_bulan_pelaporan_lpj');
        });

        Schema::table('realisasi_anggarans', function (Blueprint $table) {
            $table->dropForeign(['id_bulan_pelaporan_lpj']);
            $table->dropColumn('id_bulan_pelaporan_lpj');
        });

        // 2. Drop the `bulan_pelaporan_lpj` table
        Schema::dropIfExists('bulan_pelaporan_lpj');

        // 3. Add `id_tgl_frekuensi` column and its foreign keys
        Schema::table('approval_lpj', function (Blueprint $table) {
            $table->unsignedBigInteger('id_tgl_frekuensi')->after('id');
            $table->foreign('id_tgl_frekuensi')
                ->references('id')
                ->on('tanggal_frekuensi_pelaksanaan_projects')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::table('realisasi_anggarans', function (Blueprint $table) {
            $table->unsignedBigInteger('id_tgl_frekuensi')->after('id_item_anggaran');
            $table->foreign('id_tgl_frekuensi')
                ->references('id')
                ->on('tanggal_frekuensi_pelaksanaan_projects')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // We cannot fully reverse without recreating `bulan_pelaporan_lpj` table and its data.
        // But we can recreate the schema structure if needed.
        Schema::table('realisasi_anggarans', function (Blueprint $table) {
            $table->dropForeign(['id_tgl_frekuensi']);
            $table->dropColumn('id_tgl_frekuensi');
        });

        Schema::table('approval_lpj', function (Blueprint $table) {
            $table->dropForeign(['id_tgl_frekuensi']);
            $table->dropColumn('id_tgl_frekuensi');
        });

        Schema::create('bulan_pelaporan_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->date('bulan_pelaporan');
            $table->tinyInteger('status_lpj')->default(0);
            $table->timestamps();
        });

        Schema::table('approval_lpj', function (Blueprint $table) {
            $table->unsignedBigInteger('id_bulan_pelaporan_lpj')->after('id');
            $table->foreign('id_bulan_pelaporan_lpj')->references('id')->on('bulan_pelaporan_lpj')->onDelete('cascade')->onUpdate('cascade');
        });

        Schema::table('realisasi_anggarans', function (Blueprint $table) {
            $table->unsignedBigInteger('id_bulan_pelaporan_lpj')->after('id_item_anggaran');
            $table->foreign('id_bulan_pelaporan_lpj')->references('id')->on('bulan_pelaporan_lpj')->onDelete('restrict')->onUpdate('cascade');
        });
    }
};
