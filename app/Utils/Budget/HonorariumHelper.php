<?php

namespace App\Utils\Budget;

use App\Models\KategoriItemAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;

class HonorariumHelper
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
}