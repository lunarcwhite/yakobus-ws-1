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
        Schema::table('kategori_item_anggaran', function (Blueprint $table) {
            $table->float('max_perubahan_persen')->default(20);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kategori_item_anggaran', function (Blueprint $table) {
            $table->dropColumn('max_perubahan_persen');
        });
    }
};
