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
        Schema::table('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->foreign('id_anggaran_program_kerja', 'uapk_id_apk_fk')
                ->references('id')
                ->on('anggaran_program_kerja')
                ->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('update_anggaran_program_kerja', function (Blueprint $table) {
            try {
                $table->dropForeign('uapk_id_apk_fk');
            } catch (\Throwable $e) {
                try {
                    $table->dropForeign(['id_anggaran_program_kerja']);
                } catch (\Throwable $e2) {}
            }
        });
    }
};
