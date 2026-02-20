<?php

namespace App\Utils;

use App\Models\ProgramKerja;

class ProgramKerjaPicPicker
{
    /**
     * Ambil AKTOR PIC Project
     */
    public static function getPicAktor(ProgramKerja $programKerja)
    {
        return $programKerja->aktor()
            ->whereHas(
                'peran',
                fn($q) => $q->where('peran', 'PIC Project')
            )
            ->with('employee')
            ->get();
    }

    /**
     * Ambil NAMA PIC Project dengan format: 1. Nama, 2. Nama
     */
    public static function get(ProgramKerja $programKerja): ?string
    {
        $aktors = self::getPicAktor($programKerja);

        if ($aktors->isEmpty()) {
            return null;
        }

        // Menggabungkan nama dengan format nomor dan dipisahkan koma
        return $aktors->map(function ($aktor, $index) {
            $nama = $aktor->employee->nama ?? 'Tanpa Nama';
            return "{$nama}";
        })->implode(', ');
    }
}
