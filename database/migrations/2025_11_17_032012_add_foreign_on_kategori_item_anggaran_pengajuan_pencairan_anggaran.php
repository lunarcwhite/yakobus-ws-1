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
        Schema::table('list_kategori_item_pencairan', function (Blueprint $table) {
            $table->foreign('id_pencairan_anggaran')->references('id')->on('pengajuan_pencairan_anggarans')->onDelete('restrict')->onUpdate('cascade');
            $table->foreign('id_kategori_item_anggaran')->references('id')->on('kategori_item_anggaran')->onDelete('restrict')->onUpdate('cascade');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('list_kategori_item_pencairan', function (Blueprint $table) {
            $table->dropForeign(['id_kategori_item_anggaran']);
            $table->dropForeign(['id_pencairan_anggaran']);
        });
    }
};
