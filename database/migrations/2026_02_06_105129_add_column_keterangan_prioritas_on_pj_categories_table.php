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
        Schema::table('pj_categories', function (Blueprint $table) {
            $table->text('contoh_kegiatan')->nullable();
            $table->text('sifat_waktu')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pj_categories', function (Blueprint $table) {
            $table->dropColumn([
                'contoh_kegiatan',
                'sifat_waktu'
            ]);
        });
    }
};
