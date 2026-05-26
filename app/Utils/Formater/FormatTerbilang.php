<?php

namespace App\Utils\Formater;

class FormatTerbilang
{
    public static function make($nilai)
    {
        $nilai = abs($nilai);
        $huruf = ['', 'SATU', 'DUA', 'TIGA', 'EMPAT', 'LIMA', 'ENAM', 'TUJUH', 'DELAPAN', 'SEMBILAN', 'SEPULUH', 'SEBELAS'];
        $temp = '';

        if ($nilai < 12) {
            $temp = ' ' . $huruf[$nilai];
        } elseif ($nilai < 20) {
            $temp = self::make($nilai - 10) . ' BELAS ';
        } elseif ($nilai < 100) {
            $temp = self::make($nilai / 10) . ' PULUH ' . self::make($nilai % 10);
        } elseif ($nilai < 200) {
            $temp = ' seratus' . self::make($nilai - 100);
        } elseif ($nilai < 1000) {
            $temp = self::make($nilai / 100) . ' RATUS ' . self::make($nilai % 100);
        } elseif ($nilai < 2000) {
            $temp = ' seribu' . self::make($nilai - 1000);
        } elseif ($nilai < 1000000) {
            $temp = self::make($nilai / 1000) . ' RIBU ' . self::make($nilai % 1000);
        } elseif ($nilai < 1000000000) {
            $temp = self::make($nilai / 1000000) . ' JUTA ' . self::make($nilai % 1000000);
        } elseif ($nilai < 1000000000000) {
            $temp = self::make($nilai / 1000000000) . ' MILIYAR ' . self::make(fmod($nilai, 1000000000));
        }

        return trim($temp);
    }
}
