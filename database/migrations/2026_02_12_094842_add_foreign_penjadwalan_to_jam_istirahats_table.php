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
        Schema::table('jam_istirahats', function (Blueprint $table) {
            $table->foreign('id_penjadwalan_kelas')->references('id')->on('penjadwalan_kelas')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jam_istirahats', function (Blueprint $table) {
            $table->dropForeign(['id_penjadwalan_kelas']);
        });
    }
};
