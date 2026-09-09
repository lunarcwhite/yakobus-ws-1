<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ForeignKeyDefinition;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('daftar_kebutuhans', function (Blueprint $table) {
            $table->foreign('id_item_anggaran')->references('id')->on('item_anggaran')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_anggaran_program_kerja')->references('id')->on('anggaran_program_kerja')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('daftar_kebutuhans')) {
            Schema::table('daftar_kebutuhans', function (Blueprint $table) {
                if (Schema::hasColumn('daftar_kebutuhans', 'id_item_anggaran')) {
                    try {
                        $table->dropForeign(['id_item_anggaran']);
                    } catch (\Throwable $e) {}
                }
                if (Schema::hasColumn('daftar_kebutuhans', 'id_anggaran_program_kerja')) {
                    try {
                        $table->dropForeign(['id_anggaran_program_kerja']);
                    } catch (\Throwable $e) {}
                }
            });
        }
    }
};
