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
        Schema::table('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->foreign('id_program_kerja')->references('id')->on('program_kerja')->onDelete('restrict')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->dropForeign(['id_program_kerja']);
        });
    }
};
