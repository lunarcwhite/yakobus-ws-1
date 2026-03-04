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
        Schema::table('anggaran_program_kerja', function (Blueprint $table) {
            $table->dropForeign(['id_program_kerja']);
            $table->foreign('id_program_kerja')->references('id')->on('program_kerja')->onDelete('cascade')->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('anggaran_program_kerja', function (Blueprint $table) {
            $table->dropForeign(['id_program_kerja']);
            $table->foreign('id_program_kerja')->references('id')->on('program_kerja')->onDelete('cascade')->cascadeOnUpdate();
        });
    }
};
