<?php

namespace App\Filament\Helpers;

use App\Utils\Budget\CustomizedRateChecker;
use Illuminate\Support\HtmlString;

class CustomizedRateBadgeHelper
{
    /**
     * Return HtmlString badge plafon (Aman / Stretching / Over Limit).
     * Universal: bisa dipakai di description(), infolist, view, dll.
     */
    public static function make($idItemAnggaran, float $rate)
    {
        if (! $idItemAnggaran) {
            return null;
        }

        $result = app(CustomizedRateChecker::class)->check(
            $idItemAnggaran,
            $rate
        );

        // kalau plafon belum diset, kamu bisa pilih return null atau tampilkan info
        if (($result['status'] ?? null) === 'tidak_berubah') {
            return false;
        }

        $cfg = [
            'border' => '#fcd34d',
            'bg' => '#fef9c3',
            'color' => '#92400e',
            'icon' => '💡',
        ];

        // Tooltip / detail kecil (optional)
        $detail = "Customized rate: {$result['rate']} | Standar rate: {$result['standarRate']} | Perubahan: {$result['persentasePerubahan']}";

        return new HtmlString("
            <span
                title=\"{$detail}\"
                style=\"
                    display:inline-flex;
                    align-items:center;
                    gap:6px;
                    padding:2px 8px;
                    border-radius:999px;
                    border:1px solid {$cfg['border']};
                    background:{$cfg['bg']};
                    color:{$cfg['color']};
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
