<?php

namespace App\Utils\ProgramKerja;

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

        $namaProject = ColoringNamaProgramKerjaBasedOnPriority::make($record);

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
