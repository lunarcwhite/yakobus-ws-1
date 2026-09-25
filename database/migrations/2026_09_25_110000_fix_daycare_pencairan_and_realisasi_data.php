<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambahkan kolom id_anggaran_program_kerja ke tabel realisasi_anggarans jika belum ada
        if (!Schema::hasColumn('realisasi_anggarans', 'id_anggaran_program_kerja')) {
            Schema::table('realisasi_anggarans', function (Blueprint $table) {
                $table->unsignedBigInteger('id_anggaran_program_kerja')
                    ->nullable()
                    ->after('id_pencairan_anggaran');

                $table->foreign('id_anggaran_program_kerja', 'realisasi_anggarans_id_apk_foreign')
                    ->references('id')
                    ->on('anggaran_program_kerja')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        // 2. Data Fix untuk event Daycare:
        // A. Ubah id_tgl_frekuensi pada record pencairan ID 225 dari 47328 (Kuartal 2) menjadi 47327 (Kuartal 1)
        DB::table('pengajuan_pencairan_anggarans')
            ->where('id', 225)
            ->update([
                'id_tgl_frekuensi' => 47327,
                'updated_at' => now(),
            ]);

        // B. Hapus sisa realisasi sinkronisasi lama di frekuensi 47328 (Realisasi ID 324 yang tidak punya nota)
        DB::table('realisasi_anggarans')
            ->where('id', 324)
            ->where('id_tgl_frekuensi', 47328)
            ->where('id_pencairan_anggaran', 225)
            ->delete();

        // C. Tautkan id_pencairan_anggaran = 225 pada ke-7 record realisasi anggaran (ID 366-372) di frekuensi 47327
        // Beserta pemetaan id_anggaran_program_kerja masing-masing
        $mappingApk = [
            366 => 7488, // lego jumbo (283.551)
            367 => 7489, // puzzle angka & huruf (25.613)
            368 => 7491, // puzzle hewan laut besar (155.639)
            369 => 7492, // set alat masak mainan (92.481)
            370 => 7493, // blocks rumah susun (140.624)
            371 => 7505, // cat finger paint (425.373)
            372 => 7494, // mideer traffic animal discovery (119.106)
        ];

        foreach ($mappingApk as $realisasiId => $apkId) {
            DB::table('realisasi_anggarans')
                ->where('id', $realisasiId)
                ->where('id_tgl_frekuensi', 47327)
                ->update([
                    'id_pencairan_anggaran' => 225,
                    'id_anggaran_program_kerja' => $apkId,
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rollback data fix jika diperlukan
        DB::table('pengajuan_pencairan_anggarans')
            ->where('id', 225)
            ->update([
                'id_tgl_frekuensi' => 47328,
                'updated_at' => now(),
            ]);

        DB::table('realisasi_anggarans')
            ->whereIn('id', [366, 367, 368, 369, 370, 371, 372])
            ->where('id_tgl_frekuensi', 47327)
            ->update([
                'id_pencairan_anggaran' => null,
                'id_anggaran_program_kerja' => null,
                'updated_at' => now(),
            ]);

        if (Schema::hasColumn('realisasi_anggarans', 'id_anggaran_program_kerja')) {
            Schema::table('realisasi_anggarans', function (Blueprint $table) {
                $table->dropForeign('realisasi_anggarans_id_apk_foreign');
                $table->dropColumn('id_anggaran_program_kerja');
            });
        }
    }
};
