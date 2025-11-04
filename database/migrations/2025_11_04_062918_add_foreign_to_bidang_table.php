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
        Schema::table('bidang', function (Blueprint $table) {
            $table->foreign('tahun_pelajaran_id')
                ->references('id')
                ->on('tahun_pelajaran')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->foreign('id_unit')
                ->references('id')
                ->on('organization')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bidang', function (Blueprint $table) {
            $table->dropForeign(['tahun_pelajaran_id']);
            $table->dropForeign(['id_unit']);
        });
    }
};
