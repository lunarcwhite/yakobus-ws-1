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
            $table->foreign('id_program_kerja')->references('id')->on('program_kerja')->onDelete('restrict')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('realisasi_anggarans') && Schema::hasColumn('realisasi_anggarans', 'id_program_kerja')) {
            $foreignKeys = collect(Schema::getForeignKeys('realisasi_anggarans'))->pluck('name')->all();
            if (in_array('realisasi_anggarans_id_program_kerja_foreign', $foreignKeys)) {
                Schema::table('realisasi_anggarans', function (Blueprint $table) {
                    $table->dropForeign(['id_program_kerja']);
                });
            }
        }
    }
};
