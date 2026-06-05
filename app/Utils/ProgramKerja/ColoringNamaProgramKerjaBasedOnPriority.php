<?php

namespace App\Utils\ProgramKerja;

use App\Models\ProgramKerja;
use Illuminate\Support\HtmlString;

class ColoringNamaProgramKerjaBasedOnPriority
{
    public static function make(ProgramKerja $record)
    {
        $color = [
            1 => 'green',
            2 => 'blue',
            3 => 'gray',
            4 => 'purple',
            5 => 'light blue',
        ];

        if (! $record) {
            return false;
        }

        // $namaProject = "<span style='color: {$color[$record->kategoriOutcome->penjadwalanKategori->priority ?? 5]}'>{$record->nama_program_kerja}</span>";

        $namaProject = $record->nama_program_kerja;

        return new HtmlString($namaProject);
    }
}
