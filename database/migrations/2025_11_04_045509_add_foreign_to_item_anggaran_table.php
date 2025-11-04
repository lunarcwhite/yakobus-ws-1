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
        Schema::table('item_anggaran', function (Blueprint $table) {
            $table->foreign('kode_kategori_item_anggaran')
                ->references('kode_kategori_item_anggaran')
                ->on('kategori_item_anggaran')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('item_anggaran', function (Blueprint $table) {
            $table->dropForeign(['kategori_item_anggaran_id']);
        });
    }
};
