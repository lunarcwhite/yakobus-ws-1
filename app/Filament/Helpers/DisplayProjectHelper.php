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

        // Ambil data Program Kerja
        $record = ProgramKerja::find($idProgramKerja);

        if (! $record) {
            return false;
        }

        $tooltip = TooltipProgramKerjaHelper::make($record);

        $link = ProgramKerjaLinkHelper::make($idProgramKerja);

        $content =
            '<p>' .
            $record->nama_program_kerja .
            $tooltip .
            '</p>' .
            $link;

        return new HtmlString($content);
    }
}
