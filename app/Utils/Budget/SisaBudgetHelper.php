<?php

namespace App\Utils\Budget;

use App\Models\KategoriItemAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\AnggaranProgramKerja;
use App\Models\HonorNonEkskur;
use App\Models\RincianItemPencairanAnggaran;

class SisaBudgetHelper
{
    protected static ?int $kategoriHonorId = null;

    public static function kategoriHonorId(): ?int
    {
        if (static::$kategoriHonorId !== null) {
            return static::$kategoriHonorId;
        }

        return static::$kategoriHonorId = KategoriItemAnggaran::where(
            'nama_kategori_item_anggaran',
            'Honorarium Kegiatan'
        )->value('id');
    }

    public static function totalBudget(TanggalPelaksanaanKegiatan $record): int|float
    {
        return $record
            ->anggaranProgramKerja()
            ->whereRelation(
                'itemAnggaran',
                'kategori_item_anggaran_id',
                static::kategoriHonorId()
            )
            ->sum('total_budget_line');
    }

    /**
     * Hitung sisa budget honor untuk anggaran tertentu (terintegrasi dengan rincian pencairan anggaran).
     * Jika sedang edit ($currentRincianId ada), kecualikan record itu sendiri dari total terpakai.
     */
    public static function getSisaBudgetHonor(?int $currentRincianId = null, ?int $anggaranId = null): float
    {
        if (!$anggaranId) {
            return 0;
        }

        $anggaran = AnggaranProgramKerja::find($anggaranId);
        if (!$anggaran) {
            return 0;
        }

        $totalBudget = $anggaran->total_budget_line;

        $query = HonorNonEkskur::where('id_anggaran_program_kerja', $anggaranId);

        if ($currentRincianId) {
            $query->where('id', '!=', $currentRincianId);
        }

        $terpakaiHonor = $query->sum('jumlah_honor');

        $terpakaiRincian = RincianItemPencairanAnggaran::where('id_anggaran', $anggaranId)->sum('jumlah_pengajuan');

        return max(0, $totalBudget - $terpakaiHonor - $terpakaiRincian);
    }

    /**
     * Hitung sisa budget umum pencairan anggaran untuk anggaran tertentu (terintegrasi dengan rincian honor).
     * Jika sedang edit ($currentRincianPencairanId ada), kecualikan record itu sendiri dari total terpakai.
     */
    public static function getSisaBudgetUmum(?int $currentRincianPencairanId = null, ?int $anggaranId = null): float
    {
        if (!$anggaranId) {
            return 0;
        }

        $anggaran = AnggaranProgramKerja::find($anggaranId);
        if (!$anggaran) {
            return 0;
        }

        $totalBudget = $anggaran->total_budget_line;

        $queryRincian = RincianItemPencairanAnggaran::where('id_anggaran', $anggaranId);

        if ($currentRincianPencairanId) {
            $queryRincian->where('id', '!=', $currentRincianPencairanId);
        }

        $terpakaiRincian = $queryRincian->sum('jumlah_pengajuan');

        $terpakaiHonor = HonorNonEkskur::where('id_anggaran_program_kerja', $anggaranId)->sum('jumlah_honor');

        return max(0, $totalBudget - $terpakaiRincian - $terpakaiHonor);
    }
}
