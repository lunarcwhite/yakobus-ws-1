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
        Schema::dropIfExists('list_kategori_item_pencairan');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('list_kategori_item_pencairan');

        Schema::create('list_kategori_item_pencairan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran');
            $table->unsignedBigInteger('id_kategori_item_anggaran');
            $table->timestamps();

            $table->foreign('id_pencairan_anggaran', 'fk_pencairan_anggaran_list')
                ->references('id')
                ->on('pengajuan_pencairan_anggarans')
                ->onDelete('cascade');
            
            $table->foreign('id_kategori_item_anggaran', 'fk_kategori_item_anggaran_list')
                ->references('id')
                ->on('kategori_item_anggaran')
                ->onDelete('cascade');
        });
    }
};
