<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\TanggalFrekuensiPelaksanaanProject;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Reconcile status tasks in LinimasaEventFrekuensi that are completed (status = 1) in parent TanggalPelaksanaanKegiatan
        $frequencies = TanggalFrekuensiPelaksanaanProject::whereHas('linimasaProgramKerja')
            ->with(['tanggalPelaksanaanKegiatan.linimasaProgramKerja', 'linimasaProgramKerja'])
            ->get();

        foreach ($frequencies as $freq) {
            $parent = $freq->tanggalPelaksanaanKegiatan;
            if (!$parent) {
                continue;
            }

            $parentCompleted = $parent->linimasaProgramKerja
                ->where('status', 1)
                ->whereIn('input_phase', ['Planning', 'Design'])
                ->keyBy(function ($item) {
                    return $item->id_aktivitas_kunci ? 'ak_' . $item->id_aktivitas_kunci : 'keg_' . $item->kegiatan;
                });

            if ($parentCompleted->isEmpty()) {
                continue;
            }

            foreach ($freq->linimasaProgramKerja as $childTask) {
                $key = $childTask->id_aktivitas_kunci ? 'ak_' . $childTask->id_aktivitas_kunci : 'keg_' . $childTask->kegiatan;
                if ($parentCompleted->has($key) && ($childTask->status != 1 || empty($childTask->aktual_selesai))) {
                    $parentTask = $parentCompleted->get($key);
                    $childTask->updateQuietly([
                        'status' => 1,
                        'aktual_selesai' => $childTask->aktual_selesai ?? $parentTask->aktual_selesai ?? now()->toDateString(),
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Irreversible data repair; no down action needed.
    }
};
