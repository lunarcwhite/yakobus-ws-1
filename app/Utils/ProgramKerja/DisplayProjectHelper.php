<?php

namespace App\Utils\ProgramKerja;

use App\Models\ProgramKerja;
use Illuminate\Support\HtmlString;

class DisplayProjectHelper
{
    public static function make(ProgramKerja|int|null $recordOrId)
    {
        if (! $recordOrId) {
            return false;
        }

        $record = $recordOrId instanceof ProgramKerja ? $recordOrId : ProgramKerja::find($recordOrId);

        if (! $record) {
            return false;
        }

        $namaProject = ColoringNamaProgramKerjaBasedOnPriority::make($record);

        $tooltip = TooltipProgramKerjaHelper::make($record);

        $link = ProgramKerjaLinkHelper::make($record->id);

        $content =
            '<p>' .
            $namaProject .
            $tooltip .
            '</p>' .
            $link;

        return new HtmlString($content);
    }
}
