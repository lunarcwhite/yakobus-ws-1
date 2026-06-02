<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('rincian_honor', function (Blueprint $table) {
            $table->foreignId('id_anggaran_program_kerja')
                ->nullable()
                ->after('id_tanggal_pelaksanaan_kegiatan')
                ->constrained('anggaran_program_kerja')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('rincian_honor', function (Blueprint $table) {
            $table->dropForeign(['id_anggaran_program_kerja']);
            $table->dropColumn('id_anggaran_program_kerja');
        });
    }
};
