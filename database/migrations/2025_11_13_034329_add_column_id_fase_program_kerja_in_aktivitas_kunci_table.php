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
        Schema::table('aktivitas_kunci', function (Blueprint $table) {
            $table->unsignedBigInteger('id_fase_program_kerja');

        });

        Schema::table('aktivitas_kunci', function (Blueprint $table) {

            $table->foreign('id_fase_program_kerja')->references('id')->on('fase_program_kerja')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aktivitas_kunci', function (Blueprint $table) {
            $table->dropForeign(['id_fase_program_kerja']);

        });
        Schema::table('aktivitas_kunci', function (Blueprint $table) {
            $table->dropColumn(['id_fase_program_kerja']);

        });
    }
};
