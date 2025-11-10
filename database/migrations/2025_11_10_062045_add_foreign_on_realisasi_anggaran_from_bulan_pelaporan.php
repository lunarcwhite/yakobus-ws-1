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
        Schema::table('realisasi_anggarans', function (Blueprint $table) {
            $table->foreign('id_bulan_pelaporan_lpj')->references('id')->on('bulan_pelaporan_lpj')->onDelete('restrict')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('realisasi_anggarans', function (Blueprint $table) {
            $table->dropForeign(['id_bulan_pelaporan_lpj']);
        });
    }
};
