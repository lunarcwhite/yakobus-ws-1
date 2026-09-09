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
        Schema::table('realisasi_anggarans', function (Blueprint $table) {
            $table->foreign('id_satuan_kuantitas')->references('id')->on('satuan_kuantitas')->onDelete('restrict')->onUpdate('cascade');
            $table->foreign('id_satuan_frekuensi')->references('id')->on('satuan_frekuensis')->onDelete('restrict')->onUpdate('cascade');
            $table->foreign('id_satuan_volume')->references('id')->on('satuan_volumes')->onDelete('restrict')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('realisasi_anggarans')) {
            $foreignKeys = collect(Schema::getForeignKeys('realisasi_anggarans'))->pluck('name')->all();
            Schema::table('realisasi_anggarans', function (Blueprint $table) use ($foreignKeys) {
                if (in_array('realisasi_anggarans_id_satuan_kuantitas_foreign', $foreignKeys)) {
                    $table->dropForeign(['id_satuan_kuantitas']);
                }
                if (in_array('realisasi_anggarans_id_satuan_frekuensi_foreign', $foreignKeys)) {
                    $table->dropForeign(['id_satuan_frekuensi']);
                }
                if (in_array('realisasi_anggarans_id_satuan_volume_foreign', $foreignKeys)) {
                    $table->dropForeign(['id_satuan_volume']);
                }
            });
        }
    }
};
