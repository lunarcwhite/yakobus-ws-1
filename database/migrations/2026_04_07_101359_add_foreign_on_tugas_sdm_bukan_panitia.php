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
        Schema::table('tugas_sdm_bukan_panitias', function (Blueprint $table) {
            $table->foreign('id_daftar_sdm_bukan_panitia')->references('id')->on('daftar_sdm_bukan_panitias')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tugas_sdm_bukan_panitias', function (Blueprint $table) {
            $table->dropForeign([
                'id_daftar_sdm_bukan_panitia'
            ]);
        });
    }
};
