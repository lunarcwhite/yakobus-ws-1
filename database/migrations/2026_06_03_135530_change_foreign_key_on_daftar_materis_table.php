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
        Schema::table('daftar_materis', function (Blueprint $table) {
            $table->dropForeign(['id_program_kerja']);
            $table->foreign('id_program_kerja')
                ->references('id')
                ->on('program_kerja')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daftar_materis', function (Blueprint $table) {
            $table->dropForeign(['id_program_kerja']);
            $table->foreign('id_program_kerja')
                ->references('id')
                ->on('program_kerja');
        });
    }
};
