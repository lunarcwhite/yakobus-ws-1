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
        Schema::create('kategori_item_anggaran_nota_realisasi', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_kategori_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_nota_realisasi_anggaran')->nullable();
            $table->timestamps();

            $table->foreign('id_kategori_item_anggaran', 'fk_pivot_kategori_realisasi_id')
                ->references('id')
                ->on('kategori_item_anggaran')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_nota_realisasi_anggaran', 'fk_pivot_nota_realisasi_id')
                ->references('id')
                ->on('nota_realisasi_anggarans')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kategori_item_anggaran_nota_realisasi');
    }
};
