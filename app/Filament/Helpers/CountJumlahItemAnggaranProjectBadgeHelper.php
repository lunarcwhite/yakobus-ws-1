<?php

namespace App\Filament\Helpers;

use App\Utils\BudgetItemCounter;
use Illuminate\Support\HtmlString;

class CountJumlahItemAnggaranProjectBadgeHelper
{
    /**
     * Return HtmlString badge plafon (Aman / Stretching / Over Limit).
     * Universal: bisa dipakai di description(), infolist, view, dll.
     */
    public static function make($idProgramKerja)
    {
        if (! $idProgramKerja) {
            return false;
        }

        $result = app(BudgetItemCounter::class)->count(
            $idProgramKerja,
        );

        $cfg = [
            'icon' => '💡',
        ];

        // Tooltip / detail kecil (optional)
        $detail = "Jumlah budget category: {$result['jumlahKategoriItemAnggaran']} | Jumlah budget item: {$result['jumlahItemAnggaran']} | Jumlah customized rate: {$result['jumlahCustomizedRate']}";

        return new HtmlString("
            <span
                title=\"{$detail}\"
                style=\"
                    display:inline-flex;
                    align-items:center;
                    gap:6px;
                    padding:2px 8px;
                    font-size:12px;
                    font-weight:700;
                    cursor:help;
                \"
            >
                <span style='font-size:12px;'>{$cfg['icon']}</span>
            </span>
        ");
    }
}
