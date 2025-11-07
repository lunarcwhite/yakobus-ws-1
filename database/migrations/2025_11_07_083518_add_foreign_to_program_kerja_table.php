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
        Schema::table('program_kerja', function (Blueprint $table) {
            $table->foreign('id_tahun_pelajaran')->references('id')->on('tahun_pelajaran')->cascadeOnDelete();
            $table->foreign('id_bidang')->references('id')->on('bidang')->cascadeOnDelete();
            $table->foreign('id_organization')->references('id')->on('organization')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('program_kerja', function (Blueprint $table) {
            $table->dropForeign(['id_tahun_pelajaran']);
            $table->dropForeign(['id_bidang']);
            $table->dropForeign(['id_organization']);
        });
    }
};
