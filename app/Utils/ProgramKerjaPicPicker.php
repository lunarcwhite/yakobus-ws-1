<?php

namespace App\Utils;

use App\Models\ProgramKerja;

class ProgramKerjaPicPicker
{
    /**
     * Ambil AKTOR PIC Project
     */
    public static function getPicAktor(ProgramKerja $record)
    {
        return $record->aktor()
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
    public static function get(ProgramKerja $record): ?string
    {
        $aktors = self::getPicAktor($record);

        if ($aktors->isEmpty()) {
            return null;
        }

        // Menggabungkan nama dengan format nomor dan dipisahkan koma
        return $aktors->map(function ($aktor, $index) {
            $nama = $aktor->employee->nama ?? 'Tanpa Nama';
            return "{$nama}";
        })->implode(', ');
    }

    public static function getRaw(ProgramKerja $record): array
    {
        $aktors = self::getPicAktor($record);

        if ($aktors->isEmpty()) {
            return [];
        }

        // Mengambil hanya array nama-nama saja
        return $aktors->pluck('employee.nama')->toArray();
    }
}
