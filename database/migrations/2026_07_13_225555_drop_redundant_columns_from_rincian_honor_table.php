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
        Schema::table('rincian_honor', function (Blueprint $table) {
            $table->dropColumn(['detail_pertemuan', 'anggaran_per_pertemuan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rincian_honor', function (Blueprint $table) {
            $table->json('detail_pertemuan')->nullable()->after('nama_employee');
            $table->float('anggaran_per_pertemuan')->nullable()->after('detail_pertemuan');
        });
    }
};
