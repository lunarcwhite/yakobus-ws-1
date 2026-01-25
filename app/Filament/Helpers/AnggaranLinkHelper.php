<?php

namespace App\Filament\Helpers;

use App\Enums\StatusApproval;
use App\Models\ProgramKerja;
use Illuminate\Support\HtmlString;

class AnggaranLinkHelper
{
    public static function make(
        ProgramKerja $record,
        array $hiddenStatuses = [],
        array $options = [],
        array $forceInputStatuses = [StatusApproval::PENDING], // <-- tambahan
    ): ?HtmlString {
        $hiddenStatuses = empty($hiddenStatuses)
            ? StatusApproval::hiddenForEditable()
            : $hiddenStatuses;

        $status = $record->status_approval; // bisa enum atau int, mengikuti sistem kamu
        $isReadOnly = in_array($status, $hiddenStatuses);
        $hasBudget = $record->anggaranProgramKerja->isNotEmpty();

        // 1) Read-only: hanya boleh lihat, dan hanya kalau budget sudah ada
        if ($isReadOnly) {
            if (! $hasBudget) {
                return null; // read-only tapi belum ada budget -> sembunyikan
            }

            $label = 'Lihat Budget';
        } else {
            // 2) Logic label asli
            $label = $hasBudget ? 'Lihat Budget' : '+ Input Budget';

            // 3) Pengecualian: PENDING + budget kosong harus tetap bisa input
            $forceInput = (! $hasBudget) && in_array($status, $forceInputStatuses);

            // 4) Guard asli (tetap), kecuali kasus forceInput
            if (! $hasBudget && ! $forceInput && ! $record->canInputBudget()) {
                return null;
            }
        }

        $color = $options['color'] ?? '#d97706';
        $fontWeight = $options['fontWeight'] ?? '500';

        return new HtmlString("
            <a href='{$record->getAnggaranUrl()}'
               style='color: {$color}; text-decoration: none; font-weight: {$fontWeight};'
               onmouseover='this.style.textDecoration=\"underline\"'
               onmouseout='this.style.textDecoration=\"none\"'>
               {$label}
            </a>
        ");
    }
}
