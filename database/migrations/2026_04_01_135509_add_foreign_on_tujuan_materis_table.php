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
        Schema::table('tujuan_materis', function (Blueprint $table) {
            $table->foreign('id_daftar_materi')->references('id')->on('daftar_materis')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tujuan_materis', function (Blueprint $table) {
            $table->dropForeign([
                'id_daftar_materi'
            ]);
        });
    }
};
