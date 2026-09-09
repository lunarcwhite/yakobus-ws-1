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
        Schema::table('bulan_pelaporan_lpj', function (Blueprint $table) {
            $table->foreign('id_program_kerja')->references('id')->on('program_kerja')->onDelete('restrict')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('bulan_pelaporan_lpj')) {
            $foreignKeys = collect(Schema::getForeignKeys('bulan_pelaporan_lpj'))->pluck('name')->all();
            if (in_array('bulan_pelaporan_lpj_id_program_kerja_foreign', $foreignKeys)) {
                Schema::table('bulan_pelaporan_lpj', function (Blueprint $table) {
                    $table->dropForeign(['id_program_kerja']);
                });
            }
        }
    }
};
