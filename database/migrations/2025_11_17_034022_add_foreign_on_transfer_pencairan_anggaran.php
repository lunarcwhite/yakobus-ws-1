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
        Schema::table('transfer_pencairan_anggaran', function (Blueprint $table) {
            $table->foreign('id_pencairan_anggaran')->references('id')->on('pengajuan_pencairan_anggarans')->onDelete('restrict')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transfer_pencairan_anggaran', function (Blueprint $table) {
            $table->dropForeign(['id_pencairan_anggaran']);
        });
    }
};
