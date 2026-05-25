<?php

namespace App\Filament\Helpers;

use App\Utils\Budget\UnitBudgetPlafonGuard;
use Illuminate\Support\HtmlString;

class PlafonBadgeHelper
{
    /**
     * Return HtmlString badge plafon (Aman / Stretching / Over Limit).
     * Universal: bisa dipakai di description(), infolist, view, dll.
     */
    public static function make($idOrganization, ?int $tahun = null): ?HtmlString
    {
        if (! $idOrganization) {
            return null;
        }

        $result = app(UnitBudgetPlafonGuard::class)->check(
            organizationId: (int) $idOrganization,
            tahun: $tahun,
            stretchPercent: 5.0
        );

        // kalau plafon belum diset, kamu bisa pilih return null atau tampilkan info
        if (($result['status'] ?? null) === 'no_limit') {
            return new HtmlString(
                "<span style='display:inline-flex;align-items:center;gap:6px;padding:2px 8px;border-radius:999px;border:1px solid #e5e7eb;background:#f9fafb;color:#6b7280;font-size:12px;font-weight:600;'>Plafon belum ditetapkan</span>"
            );
        }

        // mapping status -> gaya badge
        $map = [
            'ok' => [
                'text' => 'Aman (≤ Plafon)',
                'border' => '#86efac',
                'bg' => '#dcfce7',
                'color' => '#166534',
                'icon' => '✅',
            ],
            'warning' => [
                'text' => 'Stretching (+5%)',
                'border' => '#fcd34d',
                'bg' => '#fef9c3',
                'color' => '#92400e',
                'icon' => '⚠️',
            ],
            'blocked' => [
                'text' => 'Over Limit (> +5%)',
                'border' => '#fca5a5',
                'bg' => '#fee2e2',
                'color' => '#991b1b',
                'icon' => '⛔',
            ],
        ];

        $cfg = $map[$result['status']] ?? $map['ok'];

        // Tooltip / detail kecil (optional)
        $detail = "Total: {$result['total']['idr']} | Plafon: {$result['plafon']['idr']} | Limit: {$result['limit']['idr']} | Over: {$result['kelebihan']['idr']}";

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
                <span>{$cfg['text']}</span>
            </span>
        ");
    }
}
