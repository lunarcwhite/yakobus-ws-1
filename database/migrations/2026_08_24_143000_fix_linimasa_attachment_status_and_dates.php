<?php

use App\Models\LinimasaEventFrekuensi;
use App\Models\LinimasaProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Backfill LinimasaProgramKerja (Fase Perencanaan)
        LinimasaProgramKerja::whereNotNull('url_file')
            ->where('url_file', '!=', '')
            ->where(function ($q) {
                $q->where('status', 0)->orWhereNull('status');
            })
            ->update([
                'status' => 1,
                'aktual_selesai' => DB::raw('COALESCE(aktual_selesai, DATE(updated_at), CURDATE())'),
            ]);

        // 2. Backfill LinimasaEventFrekuensi (Fase Persiapan, Pelaksanaan, LPJ)
        $affectedFrekuensis = LinimasaEventFrekuensi::whereNotNull('url_file')
            ->where('url_file', '!=', '')
            ->where(function ($q) {
                $q->where('status', 0)->orWhereNull('status');
            })
            ->get();

        foreach ($affectedFrekuensis as $record) {
            $record->update([
                'status' => 1,
                'aktual_selesai' => $record->aktual_selesai ?? ($record->updated_at ? $record->updated_at->toDateString() : now()->toDateString()),
            ]);
        }

        // 3. Sinkronisasi status_persiapan pada parent TanggalFrekuensiPelaksanaanProject
        TanggalFrekuensiPelaksanaanProject::whereNull('status_persiapan')
            ->whereHas('linimasaProgramKerja', fn($q) => $q->where('input_phase', 'Preparation'))
            ->get()
            ->each(function ($freq) {
                $linimasa = $freq->linimasaProgramKerja()->where('input_phase', 'Preparation')->get();
                if ($linimasa->isNotEmpty() && $linimasa->every(fn($t) => (int)$t->status === 1)) {
                    $freq->update(['status_persiapan' => 1]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No rollback needed for data patch migration
    }
};
