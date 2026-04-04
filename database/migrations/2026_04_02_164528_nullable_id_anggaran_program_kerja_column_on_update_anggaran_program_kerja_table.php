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
            $table->dropForeign('uapk_id_apk_fk');
        });

        Schema::table('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable()->change();

            $table->foreign('id_anggaran_program_kerja', 'uapk_id_apk_fk')
                ->references('id')
                ->on('anggaran_program_kerja')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->dropForeign('uapk_id_apk_fk');
        });

        Schema::table('update_anggaran_program_kerja', function (Blueprint $table) {

            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable(false)->change();

            $table->foreign('id_anggaran_program_kerja', 'uapk_id_apk_fk')
                ->references('id')
                ->on('anggaran_program_kerja')  
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }
};
