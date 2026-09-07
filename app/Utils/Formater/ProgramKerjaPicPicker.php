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

        if ($record->relationLoaded('aktor')) {
            return $record->aktor
                ->filter(function ($aktor) use ($pic) {
                    return ($aktor->peran?->peran ?? null) === $pic;
                })
                ->values();
        }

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
     * Ambil NAMA PIC Project dipisahkan baris baru (\n) dengan penomoran angka jika lebih dari 1
     */
    public static function getWithNewline(ProgramKerja $record, string $separator = "\n"): ?string
    {
        $aktors = self::getPicAktor($record);

        if ($aktors->isEmpty()) {
            return null;
        }

        if ($aktors->count() === 1) {
            return $aktors->first()->employee->nama ?? 'Belum di set';
        }

        return $aktors->map(function ($aktor, $index) {
            $no = $index + 1;
            $nama = $aktor->employee->nama ?? 'Belum di set';
            return "{$no}. {$nama}";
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
