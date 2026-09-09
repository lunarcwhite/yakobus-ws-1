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
        Schema::table('daftar_kebutuhans', function (Blueprint $table) {
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('daftar_kebutuhans')) {
            Schema::table('daftar_kebutuhans', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('daftar_kebutuhans', 'id_item_anggaran')) {
                    $columns[] = 'id_item_anggaran';
                }
                if (Schema::hasColumn('daftar_kebutuhans', 'id_anggaran_program_kerja')) {
                    $columns[] = 'id_anggaran_program_kerja';
                }
                if (!empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
