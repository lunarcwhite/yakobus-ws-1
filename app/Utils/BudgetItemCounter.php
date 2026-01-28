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

        // Hitung kategori unik
        $kategoriIds = [];

        foreach ($allItemAnggaran as $itemAnggaran) {

            // Collect kategori
            if ($itemAnggaran->itemAnggaran->kategoriItemAnggaran) {
                $kategoriIds[] = $itemAnggaran->itemAnggaran->kategoriItemAnggaran->id;
            }

            // Cek rate berubah atau tidak
            $checkIfCustomize = CustomizedRateChecker::check(
                $itemAnggaran->itemAnggaran->id,
                $itemAnggaran->harga_satuan
            );

            // Sesuaikan status sesuai kode Anda (sebelumnya "berubah" tetapi di checker "Customized")
            if ($checkIfCustomize['status'] === 'berubah') {
                $countCustomizedRate++;
            }
        }

        // Hitung kategori unik
        $jumlahKategori = count(array_unique($kategoriIds));

        return [
            'jumlahItemAnggaran'   => $countItemAnggaran,
            'jumlahCustomizedRate' => $countCustomizedRate,
            'jumlahKategoriItemAnggaran' => $jumlahKategori,
        ];
    }
}
