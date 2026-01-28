<?php

namespace App\Utils;

use App\Models\ItemAnggaran;

class CustomizedRateChecker
{
    public static function check(string $namaAnggaran, float $rate)
    {
        $itemAnggaran = ItemAnggaran::where('nama_item_anggaran', $namaAnggaran)->first();

        $standarRate = $itemAnggaran ? (float) $itemAnggaran->budget_item_anggaran : 0;
        $status = 'tidak_berubah';

        if ($itemAnggaran) {
            if ($standarRate != $rate) {
                $status = 'berubah';
            }
        }

        // Hitung persentase perubahan
        // Jika standarRate 0, maka persentase tidak bisa dihitung
        if ($standarRate > 0) {
            $persentasePerubahan = (($rate - $standarRate) / $standarRate) * 100;
        } else {
            $persentasePerubahan = 0; // atau 0, sesuai kebutuhan
        }

        return [
            'status' => $status,
            'standarRate' => FormatAngkaJadiMataUang::rupiah($standarRate), // Menggunakan FormatAngkaJadiMataUang::rupiah() untuk format angka $standarRate,
            'rate' => FormatAngkaJadiMataUang::rupiah($rate), // Menggunakan FormatAngkaJadiMataUang::rupiah() untuk format angka $rate,
            'persentasePerubahan' => $persentasePerubahan . "%",
        ];
    }
}
