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
        Schema::table('pengajuan_anggaran_transfer', function (Blueprint $table) {
            $table->dropForeign('pat_itpa_foreign');
            $table->foreign('id_transfer_pencairan_anggaran', 'pat_itpa_foreign')
                ->references('id')
                ->on('transfer_pencairan_anggaran')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajuan_anggaran_transfer', function (Blueprint $table) {
            $table->dropForeign('pat_itpa_foreign');
            $table->foreign('id_transfer_pencairan_anggaran', 'pat_itpa_foreign')
                ->references('id')
                ->on('transfer_pencairan_anggaran')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });
    }
};
