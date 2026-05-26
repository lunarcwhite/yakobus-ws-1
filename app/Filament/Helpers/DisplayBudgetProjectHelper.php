<?php

namespace App\Filament\Helpers;

use App\Models\ProgramKerja;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Illuminate\Support\HtmlString;

class DisplayBudgetProjectHelper
{

    public static function make(int $idProgramKerja)
    {
        if (! $idProgramKerja) {
            return false;
        }

        // Cari record ProgramKerja berdasarkan ID
        $record = ProgramKerja::find($idProgramKerja);

        // Jika record tidak ditemukan, cegah error
        if (! $record) {
            return false;
        }

        $content = "<p>" . FormatAngkaJadiMataUang::rupiah($record->anggaranProgramKerja->sum('total_budget_line'))
            . CountJumlahItemAnggaranProjectTooltipHelper::make($record->id) . "</p>"
            . AnggaranLinkHelper::make($record);

        return new HtmlString($content);
    }
}
