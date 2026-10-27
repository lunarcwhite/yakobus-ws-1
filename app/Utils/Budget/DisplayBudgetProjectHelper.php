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

        $activeEventIds = \Illuminate\Support\Facades\DB::table('tanggal_pelaksanaan_kegiatan')
            ->where('id_program_kerja', $record->id)
            ->where('is_active', '!=', \App\Enums\StatusActiveEvent::NON_ACTIVE->value)
            ->pluck('id');
        $totalBudget = $record->relationLoaded('anggaranProgramKerja')
            ? $record->anggaranProgramKerja->whereIn('id_tanggal_pelaksanaan_kegiatan', $activeEventIds)->sum('total_budget_line')
            : $record->anggaranProgramKerja()->whereIn('id_tanggal_pelaksanaan_kegiatan', $activeEventIds)->sum('total_budget_line');

        $content = "<p>" . FormatAngkaJadiMataUang::rupiah($totalBudget) . "</p>"
            . AnggaranLinkHelper::make($record);

        return new HtmlString($content);
    }
}
