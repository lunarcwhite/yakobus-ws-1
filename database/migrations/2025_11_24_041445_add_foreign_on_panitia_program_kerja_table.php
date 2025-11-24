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
        Schema::table('panitia_program_kerjas', function (Blueprint $table) {
            $table->foreign('id_program_kerja')->references('id')->on('program_kerja')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_jabatan_panitia')->references('id')->on('jabatan_panitias')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('panitia_program_kerjas', function (Blueprint $table) {
            $table->dropForeign(['id_program_kerja']);
            $table->dropForeign(['id_jabatan_panitia']);
        });
    }
};
