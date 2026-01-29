<?php

namespace App\Utils;

use App\Models\AnggaranProgramKerja;

class BudgetItemCounter
{
    public static function count($idProgramKerja)
    {
        $allItemAnggaran = AnggaranProgramKerja::with('itemAnggaran', 'itemAnggaran.kategoriItemAnggaran')
            ->where('id_program_kerja', $idProgramKerja)
            ->get();

        $countItemAnggaran = $allItemAnggaran->count();
        $countCustomizedRate = 0;

        // Kategori ID unik
        $kategoriIds = [];

        // --- Tambahan: Struktur grouping kategori ---
        $kategoriGrouped = [];

        foreach ($allItemAnggaran as $angg) {

            $item = $angg->itemAnggaran;

            if ($item) {

                // --- Kumpulkan kategori unik ---
                if ($item->kategoriItemAnggaran) {

                    $kategori = $item->kategoriItemAnggaran;
                    $kategoriIds[] = $kategori->id;

                    // Jika kategori belum ada dalam grouped → inisialisasi
                    if (!isset($kategoriGrouped[$kategori->id])) {
                        $kategoriGrouped[$kategori->id] = [
                            'id_kategori' => $kategori->id,
                            'nama_kategori_item_anggaran' => $kategori->nama_kategori_item_anggaran,
                            'items' => [],
                            'total_budget_kategori' => 0
                        ];
                    }
                    // --- Cek customized rate ---
                    $checkIfCustomize = CustomizedRateChecker::check(
                        $item->id,
                        $angg->harga_satuan
                    );

                    $isCustomized = $checkIfCustomize['status'] === 'berubah';
                    // Masukkan item anggaran ke dalam kategori ini
                    $kategoriGrouped[$kategori->id]['items'][] = [
                        'id_item_anggaran' => $item->id,
                        'nama_item_anggaran' => $item->nama_item_anggaran,
                        'total_budget_line' => $angg->total_budget_line,
                        'is_customized_rate'      => $isCustomized,
                        'standar_rate'            => $checkIfCustomize['standarRate'],
                        'current_rate'            => $checkIfCustomize['rate'],
                        'persentase_perubahan'    => $checkIfCustomize['persentasePerubahan'],
                    ];

                    // Tambahkan total budget kategori
                    $kategoriGrouped[$kategori->id]['total_budget_kategori'] += $angg->total_budget_line;
                }
            }

            // --- Cek customized rate (kode asli tidak saya ubah) ---
            $checkIfCustomize = CustomizedRateChecker::check(
                $item->id,
                $angg->harga_satuan
            );

            if ($checkIfCustomize['status'] === 'berubah') {
                $countCustomizedRate++;
            }
        }

        // Hitung kategori unik
        $jumlahKategori = count(array_unique($kategoriIds));

        return [
            'jumlahItemAnggaran'           => $countItemAnggaran,
            'jumlahCustomizedRate'         => $countCustomizedRate,
            'jumlahKategoriItemAnggaran'   => $jumlahKategori,
            'kategoriGrouped'              => array_values($kategoriGrouped),
        ];
    }
}
