<?php

namespace App\Utils\Formater;

use App\Models\KategoriOutcome;

class KategoriOutcomeMaper
{
    /**
     * Get category list based on organization ID.
     *
     * @param int|string $namaOrganization
     * @return array
     */
    public static function fetch(String $namaOrganization)
    {
        /**
         * Mapping organisasi ke unit pendidikan.   
         * Silakan sesuaikan ke database kamu.
         */
        $mapUnit = [
            'TK'  => 'TK',
            'SD'  => 'SD',
            'SMP' => 'SMP',
            'SMA' => 'SMA',
            'CCD' => 'CCD'
        ];

        // Tentukan unit organisasi
        $unit = $mapUnit[$namaOrganization] ?? 'OTHER';

        /**
         * Rules kategori berdasarkan unit
         * Menggunakan id_statis sebagai referensi
         */
        $rules = [
            'TK'    => [2, 3, 4, 5],
            'SD'    => [1, 2, 3, 4, 5],
            'SMP'   => [1, 3, 4, 5],
            'SMA'   => [1, 3, 4, 5],
            'CCD'   => [3, 5],
            'OTHER' => [5],
        ];

        $allowedStaticIds = $rules[$unit] ?? [5];

        /**
         * Ambil data dari DB berdasarkan id_statis
         * Tetapi gunakan id (PK) sebagai key akhir
         */
        return KategoriOutcome::whereIn('id_statis', $allowedStaticIds)
            ->with('penjadwalanKategori')
            ->orderBy('id_statis')
            ->get()
            ->mapWithKeys(function ($item) {
                return [
                    $item->id => $item->kategori_outcome . ' (Prioritas ' . $item->penjadwalanKategori->priority . ')',
                ];
            })
            ->toArray();
    }
}
