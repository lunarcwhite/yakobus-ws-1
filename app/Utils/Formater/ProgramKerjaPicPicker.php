<?php

namespace App\Utils\Formater;

use App\Models\ProgramKerja;
use App\Slug\PicProject;

class ProgramKerjaPicPicker
{
    /**
     * Ambil AKTOR PIC Project
     */
    public static function getPicAktor(ProgramKerja $record)
    {
        $pic = PicProject::get();
        return $record->aktor()
            ->whereHas(
                'peran',
                fn($q) => $q->where('peran', $pic)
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
            $nama = $aktor->employee->nama ?? 'Belum di set';
            return "{$nama}";
        })->implode(', ');
    }

    /**
     * Ambil NAMA PIC Project dipisahkan baris baru (\n)
     */
    public static function getWithNewline(ProgramKerja $record, string $separator = "\n"): ?string
    {
        $aktors = self::getPicAktor($record);

        if ($aktors->isEmpty()) {
            return null;
        }

        return $aktors->map(function ($aktor) {
            return $aktor->employee->nama ?? 'Belum di set';
        })->implode($separator);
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
