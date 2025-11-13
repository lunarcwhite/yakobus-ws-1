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

            $table->dropForeign(['id_program_kerja']);
            $table->dropForeign(['id_fase_aktifitas']);
            $table->dropColumn(['id_program_kerja', 'id_fase_aktifitas']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aktivitas_kunci', function (Blueprint $table) {

            $table->unsignedBigInteger('id_program_kerja')->after('id');
            $table->unsignedBigInteger('id_fase_aktifitas')->after('id_program_kerja');

            $table->foreign('id_program_kerja')->references('id')->on('program_kerja');
            $table->foreign('id_fase_aktifitas')->references('id')->on('fase_aktifitas');
        });
    }
};
