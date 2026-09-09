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
        if (Schema::hasTable('list_kategori_item_pencairan')) {
            $foreignKeys = collect(Schema::getForeignKeys('list_kategori_item_pencairan'))->pluck('name')->all();
            Schema::table('list_kategori_item_pencairan', function (Blueprint $table) use ($foreignKeys) {
                if (in_array('list_kategori_item_pencairan_id_kategori_item_anggaran_foreign', $foreignKeys)) {
                    $table->dropForeign(['id_kategori_item_anggaran']);
                } elseif (in_array('fk_kategori_item_anggaran_list', $foreignKeys)) {
                    $table->dropForeign('fk_kategori_item_anggaran_list');
                }
                if (in_array('list_kategori_item_pencairan_id_pencairan_anggaran_foreign', $foreignKeys)) {
                    $table->dropForeign(['id_pencairan_anggaran']);
                } elseif (in_array('fk_pencairan_anggaran_list', $foreignKeys)) {
                    $table->dropForeign('fk_pencairan_anggaran_list');
                }
            });
        }
    }
};
