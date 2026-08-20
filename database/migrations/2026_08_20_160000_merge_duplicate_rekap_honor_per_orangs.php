<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Menggabungkan data duplikat rekap_honor_per_orangs untuk orang yang sama pada bulan yang sama.
     */
    public function up(): void
    {
        if (!Schema::hasTable('rekap_honor_per_orangs') || !Schema::hasTable('pengajuan_honors')) {
            return;
        }

        $allRekaps = DB::table('rekap_honor_per_orangs')->get();

        // Kelompokkan per bulan dan normalized nama
        $grouped = $allRekaps->groupBy(function ($item) {
            $name = filled($item->nama) ? mb_strtoupper(trim($item->nama), 'UTF-8') : ('id_emp_' . ($item->id_employee ?? ''));
            return $item->bulan . '||' . $name;
        });

        foreach ($grouped as $key => $records) {
            if ($records->count() <= 1) {
                continue;
            }

            // Urutkan berdasarkan ID terendah sebagai record utama
            $sorted = $records->sortBy('id')->values();
            $primary = $sorted->first();
            $duplicates = $sorted->slice(1);
            $duplicateIds = $duplicates->pluck('id')->toArray();

            // 1. Alihkan relasi pengajuan_honors ke primary record
            DB::table('pengajuan_honors')
                ->whereIn('rekap_honor_per_orang_id', $duplicateIds)
                ->update(['rekap_honor_per_orang_id' => $primary->id]);

            // 2. Kumpulkan field pengayaan (enrichment)
            $idEmployee = $primary->id_employee ?: $duplicates->pluck('id_employee')->filter()->first();
            $pelatihId = $primary->pelatih_id ?: $duplicates->pluck('pelatih_id')->filter()->first();
            $totalDibayarkan = (float) $primary->dibayarkan + (float) $duplicates->sum('dibayarkan');

            // 3. Hitung ulang total_honor dari pengajuan_honors yang tertaut
            $totalHonor = (float) DB::table('pengajuan_honors')
                ->where('rekap_honor_per_orang_id', $primary->id)
                ->sum('total_amount');

            // 4. Update record utama
            DB::table('rekap_honor_per_orangs')
                ->where('id', $primary->id)
                ->update([
                    'id_employee' => $idEmployee,
                    'pelatih_id' => $pelatihId,
                    'total_honor' => $totalHonor,
                    'dibayarkan' => $totalDibayarkan > 0 ? $totalDibayarkan : null,
                ]);

            // 5. Hapus record duplikat
            DB::table('rekap_honor_per_orangs')
                ->whereIn('id', $duplicateIds)
                ->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Penggabungan data tidak dapat di-rollback otomatis secara lossless
    }
};
