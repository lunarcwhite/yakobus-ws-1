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
        Schema::table('transfer_pencairan_anggaran', function (Blueprint $table) {
            $table->dropColumn('bukti_transfer');
        });

        Schema::table('pengajuan_anggaran_transfer', function (Blueprint $table) {
            $table->string('bukti_transfer')->nullable()->after('bank_sumber');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajuan_anggaran_transfer', function (Blueprint $table) {
            $table->dropColumn('bukti_transfer');
        });

        Schema::table('transfer_pencairan_anggaran', function (Blueprint $table) {
            $table->string('bukti_transfer')->nullable()->after('no_rekening');
        });
    }
};
