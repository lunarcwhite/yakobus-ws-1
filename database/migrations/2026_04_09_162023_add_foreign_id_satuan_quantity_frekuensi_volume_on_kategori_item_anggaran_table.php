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
            $table->foreign('id_satuan_kuantitas')->references('id')->on('satuan_kuantitas')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('id_satuan_frekuensi')->references('id')->on('satuan_frekuensis')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('id_satuan_volume')->references('id')->on('satuan_volumes')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kategori_item_anggaran', function (Blueprint $table) {
            $table->dropForeign([
                'id_satuan_kuantitas'
            ]);
            $table->dropForeign([
                'id_satuan_frekuensi'
            ]);
            $table->dropForeign([
                'id_satuan_volume'
            ]);
        });
    }
};
