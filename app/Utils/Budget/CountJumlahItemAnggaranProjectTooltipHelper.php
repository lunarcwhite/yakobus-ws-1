<?php

namespace App\Utils\Budget;

use App\Utils\Budget\BudgetItemCounter;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Illuminate\Support\HtmlString;

class CountJumlahItemAnggaranProjectTooltipHelper
{
    /**
     * Tooltip untuk jumlah kategori, jumlah item, customized rate + detail kategori.
     */
    public static function make(int $idProgramKerja, ?bool $noGap = false)
    {
        return '';
    }

    public static function returnHtml($detail, $cfg, $noGap)
    {
        // if you want the icon have no gap
        if ($noGap) {
            return new HtmlString("
                            <span
                                title=\"{$detail}\"
                                style=\"
                                    display:inline-flex;
                                    align-items:center;
                                    padding:1px, 8px, 1px, 8px;
                                    font-size:12px;
                                    font-weight:700;
                                    cursor:help;
                                \"
                            >
                                <span style='font-size:12px;'>{$cfg['icon']}</span>
                            </span>
                        ");
        }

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
