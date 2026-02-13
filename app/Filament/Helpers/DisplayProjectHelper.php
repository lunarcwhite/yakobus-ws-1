<?php

namespace App\Filament\Helpers;

use App\Models\ProgramKerja;
use Illuminate\Support\HtmlString;

class DisplayProjectHelper
{
    public static function make($idProgramKerja)
    {
        if (! $idProgramKerja) {
            return false;
        }

        $color = [
            1 => 'green',
            2 => 'blue',
            3 => 'yellow',
            4 => 'red',
        ];

        // Ambil data Program Kerja
        $record = ProgramKerja::find($idProgramKerja);

        if (! $record) {
            return false;
        }

        $namaProject = "<span style='color: {$color[$record->kategoriOutcome->penjadwalanKategori->priority]}'>{$record->nama_program_kerja}</span>";

        $tooltip = TooltipProgramKerjaHelper::make($record);

        $link = ProgramKerjaLinkHelper::make($idProgramKerja);

        $content =
            '<p>' .
            $namaProject .
            $tooltip .
            '</p>' .
            $link;

        return new HtmlString($content);
    }
}
