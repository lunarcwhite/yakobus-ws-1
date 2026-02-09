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
        Schema::table('kategori_outcomes', function (Blueprint $table) {
            $table->foreign('id_pj_categories')->references('id')->on('pj_categories')->onUpdate('cascade')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kategori_outcomes', function (Blueprint $table) {
            $table->dropForeign(['id_pj_categories']);
        });
    }
};
