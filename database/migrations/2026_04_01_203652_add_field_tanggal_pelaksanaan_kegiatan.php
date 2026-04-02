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
        Schema::table('daftar_sdm_bukan_panitias', function (Blueprint $table) {
            $table->unsignedBigInteger('id_tgl_event')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daftar_sdm_bukan_panitias', function (Blueprint $table) {
            $table->dropColumn('id_tgl_event');
        });
    }
};
