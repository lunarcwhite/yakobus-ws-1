<?php

namespace App\Utils\Budget;

use App\Models\AnggaranProgramKerja;
use App\Models\RealisasiAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;

class LpjBudgetHelper
{
    /**
     * Hitung anggaran tersedia untuk frekuensi tertentu, 
     * yaitu total anggaran event dikurangi realisasi dari frekuensi lain.
     */
    public static function calculateAnggaranTersedia(TanggalFrekuensiPelaksanaanProject $owner): float
    {
        $totalAnggaranEvent = (float) AnggaranProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $owner->id_tanggal_pelaksanaan_kegiatan)
            ->sum('total_budget_line');

        $realisasiLain = (float) RealisasiAnggaran::whereHas('tanggalFrekuensi', function ($q) use ($owner) {
            $q->where('id_tanggal_pelaksanaan_kegiatan', $owner->id_tanggal_pelaksanaan_kegiatan)
              ->where('id', '!=', $owner->id);
        })->sum('total');

        return $totalAnggaranEvent - $realisasiLain;
    }
}
