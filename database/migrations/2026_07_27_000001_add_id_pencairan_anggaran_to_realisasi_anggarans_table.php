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
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable()->after('id_tgl_frekuensi');
            $table->foreign('id_pencairan_anggaran')
                ->references('id')
                ->on('pengajuan_pencairan_anggarans')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        // Otomatis sinkronkan data pengajuan transfer lama yang sudah approved saat migrasi dijalankan
        \App\Utils\Budget\LpjBudgetHelper::syncAllExistingApprovedTransfers();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('realisasi_anggarans', function (Blueprint $table) {
            $table->dropForeign(['id_pencairan_anggaran']);
            $table->dropColumn('id_pencairan_anggaran');
        });
    }
};
