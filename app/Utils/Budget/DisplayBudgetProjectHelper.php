<?php

namespace App\Utils\Budget;

use App\Models\ProgramKerja;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Illuminate\Support\HtmlString;

class DisplayBudgetProjectHelper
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

        $totalBudget = $record->relationLoaded('anggaranProgramKerja')
            ? $record->anggaranProgramKerja->sum('total_budget_line')
            : $record->anggaranProgramKerja()->sum('total_budget_line');

        $content = "<p>" . FormatAngkaJadiMataUang::rupiah($totalBudget)
            . CountJumlahItemAnggaranProjectTooltipHelper::make($record->id) . "</p>"
            . AnggaranLinkHelper::make($record);

        return new HtmlString($content);
    }
}
