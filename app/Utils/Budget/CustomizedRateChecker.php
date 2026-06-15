<?php

namespace App\Utils\Budget;

use App\Models\ItemAnggaran;
use App\Utils\Formater\FormatAngkaJadiMataUang;

class CustomizedRateChecker
{
    public static function check(int $idItemAnggaran, float $rate)
    {
        $itemAnggaran = ItemAnggaran::where('id', $idItemAnggaran)->first();

        $standarRate = $itemAnggaran ? (float) $itemAnggaran->budget_item_anggaran : 0;
        $status = 'tidak_berubah';

        if ($itemAnggaran) {
            if ($standarRate != $rate && $standarRate != 0) {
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
            'persentasePerubahan' =>  round($persentasePerubahan, 2) . '%',
        ];
    }
}
