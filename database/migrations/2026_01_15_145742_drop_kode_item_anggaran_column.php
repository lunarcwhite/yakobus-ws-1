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
            $table->dropColumn([
                'kode_kategori_item_anggaran',
                'kode_item_anggaran',
                'besaran',
                'satuan'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('item_anggaran', function (Blueprint $table) {
            $table->string('kode_kategori_item_anggaran')->nullable();
            $table->string('kode_item_anggaran')->nullable();
            $table->string('besaran')->nullable();
            $table->string('satuan')->nullable();
        });
    }
};
