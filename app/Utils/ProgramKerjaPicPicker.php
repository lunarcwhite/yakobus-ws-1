<?php

namespace App\Utils;

use App\Models\ProgramKerja;
use Illuminate\Support\Collection;

class ProgramKerjaPicPicker
{
    /**
     * Ambil AKTOR PIC Project (row aktor)
     */
    public static function getPicAktor(ProgramKerja $programKerja)
    {
        return $programKerja->aktor()
            ->whereHas(
                'peran',
                fn($q) =>
                $q->where('nama_peran', 'PIC Project')
            )
            ->with('employee')
            ->first();
    }

    /**
     * Ambil EMPLOYEE PIC Project
     */
    public static function getPicEmployee(ProgramKerja $programKerja)
    {
        return self::getPicAktor($programKerja)?->employee;
    }

    /**
     * Ambil NAMA PIC Project (string siap display)
     */
    public static function get(ProgramKerja $programKerja): ?string
    {
        return self::getPicEmployee($programKerja)?->nama;
    }
}
