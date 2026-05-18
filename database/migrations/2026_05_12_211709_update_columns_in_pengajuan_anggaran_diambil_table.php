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
        Schema::table('pengajuan_anggaran_diambil', function (Blueprint $table) {
            $table->dropColumn('anggaran');
            $table->string('no_kwitansi')->nullable()->after('nama_yang_mengambil');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajuan_anggaran_diambil', function (Blueprint $table) {
            $table->dropColumn('no_kwitansi');
            $table->float('anggaran')->nullable()->after('nama_yang_mengambil');
        });
    }
};
