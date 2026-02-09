<?php

namespace App\Filament\Helpers;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use Illuminate\Support\HtmlString;

class ProgramKerjaLinkHelper
{
    public static function make(
        int $idProgramKerja,
    ): ?HtmlString {
        $linkProject = ProgramKerjaResource::getUrl('view', ['record' => $idProgramKerja, 'tab' => "Budget"]);
        $color      = $options['color'] ?? '#d97706';
        $fontWeight = $options['fontWeight'] ?? '500';
        $label = "Lihat project";

        return new HtmlString("
            <a href='{$linkProject}'
               style='color: {$color}; text-decoration: none; font-weight: {$fontWeight};'
               onmouseover='this.style.textDecoration=\"underline\"'
               onmouseout='this.style.textDecoration=\"none\"'>
               {$label}
            </a>
        ");
    }
}
