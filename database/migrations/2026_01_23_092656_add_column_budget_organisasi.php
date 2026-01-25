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
        Schema::table('organization', function (Blueprint $table) {
            $table->float('anggaran_organization')->default(0)->nullable();
            $table->integer('jumlah_siswa')->default(0)->nullable();
            $table->float('anggaran_per_siswa')->default(0)->nullable();
            $table->string('nama_organization_full')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('organization', function (Blueprint $table) {
            $table->dropColumn([
                'anggaran_organization',
                'jumlah_siswa',
                'anggaran_per_siswa',
                'nama_organization_full'
            ]);
        });
    }
};
