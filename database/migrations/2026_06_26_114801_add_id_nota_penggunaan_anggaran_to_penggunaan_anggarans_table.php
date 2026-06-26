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
        Schema::table('penggunaan_anggarans', function (Blueprint $table) {
            $table->unsignedBigInteger('id_nota_penggunaan_anggaran')->nullable()->after('id_tanggal_frekuensi_pelaksanaan_project');
            $table->foreign('id_nota_penggunaan_anggaran')
                ->references('id')
                ->on('nota_penggunaan_anggarans')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penggunaan_anggarans', function (Blueprint $table) {
            $table->dropForeign(['id_nota_penggunaan_anggaran']);
            $table->dropColumn('id_nota_penggunaan_anggaran');
        });
    }
};
