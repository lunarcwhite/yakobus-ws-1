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
            $table->unsignedBigInteger('id_nota_realisasi_anggaran')->nullable()->after('id_tgl_frekuensi');
            $table->foreign('id_nota_realisasi_anggaran')
                ->references('id')
                ->on('nota_realisasi_anggarans')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('realisasi_anggarans', function (Blueprint $table) {
            $table->dropForeign(['id_nota_realisasi_anggaran']);
            $table->dropColumn('id_nota_realisasi_anggaran');
        });
    }
};
