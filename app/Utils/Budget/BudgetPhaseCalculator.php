<?php

namespace App\Utils\Budget;

use App\Models\AnggaranProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class BudgetPhaseCalculator
{
    /**
     * Menghitung total anggaran fase Desain untuk sebuah TanggalPelaksanaanKegiatan.
     * Mengambil dari UpdateAnggaranProgramKerja (backup) jika ada,
     * jika tidak ada menggunakan AnggaranProgramKerja.
     *
     * @param TanggalPelaksanaanKegiatan|int $event
     * @return float
     */
    public static function getDesignBudget($event): float
    {
        $eventId = $event instanceof TanggalPelaksanaanKegiatan ? $event->id : $event;

        $backupQuery = \App\Models\UpdateAnggaranProgramKerja::where('id_tgl_event', $eventId);

        if ($backupQuery->exists()) {
            return (float) $backupQuery->sum('total_budget_line');
        }

        return (float) AnggaranProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $eventId)->sum('total_budget_line');
    }

    /**
     * Menghitung total anggaran fase Perencanaan untuk sebuah TanggalPelaksanaanKegiatan.
     * Murni mengambil dari AnggaranProgramKerja berjalan.
     *
     * @param TanggalPelaksanaanKegiatan|int $event
     * @return float
     */
    public static function getPlanningBudget($event): float
    {
        $eventId = $event instanceof TanggalPelaksanaanKegiatan ? $event->id : $event;

        return (float) AnggaranProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $eventId)
            ->sum('total_budget_line');
    }

    /**
     * Subquery untuk digunakan dalam addSelect() pada query TanggalPelaksanaanKegiatan (contoh: di Filament Table)
     * untuk mendapatkan aggregate budget_desain secara efisien.
     */
    public static function getDesignBudgetSubquery()
    {
        return DB::raw("COALESCE(
            (SELECT SUM(total_budget_line) FROM update_anggaran_program_kerja WHERE id_tgl_event = tanggal_pelaksanaan_kegiatan.id),
            (SELECT SUM(total_budget_line) FROM anggaran_program_kerja WHERE id_tanggal_pelaksanaan_kegiatan = tanggal_pelaksanaan_kegiatan.id),
            0
        )");
    }

    /**
     * Subquery untuk digunakan dalam addSelect() pada query TanggalPelaksanaanKegiatan (contoh: di Filament Table)
     * untuk mendapatkan aggregate budget_perencanaan secara efisien.
     */
    public static function getPlanningBudgetSubquery()
    {
        return AnggaranProgramKerja::query()
            ->whereColumn('anggaran_program_kerja.id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id')
            ->selectRaw('SUM(anggaran_program_kerja.total_budget_line)');
    }
}
