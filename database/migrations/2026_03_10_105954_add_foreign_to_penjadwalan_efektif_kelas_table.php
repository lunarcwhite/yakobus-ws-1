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
        Schema::table('penjadwalan_efektif_kelas', function (Blueprint $table) {
            $table->foreign('id_penjadwalan_efektif')->references('id')->on('penjadwalan_efektif')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_penjadwalan_kelas')->references('id')->on('penjadwalan_kelas')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penjadwalan_efektif_kelas', function (Blueprint $table) {
            $table->dropForeign(['id_penjadwalan_efektif']);
            $table->dropForeign(['id_penjadwalan_kelas']);
        });
    }
};
