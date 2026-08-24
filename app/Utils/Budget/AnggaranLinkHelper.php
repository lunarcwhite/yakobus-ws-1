<?php

namespace App\Utils\Budget;

use App\Enums\StatusApproval;
use App\Models\ProgramKerja;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class AnggaranLinkHelper
{
    public static function make(
        ProgramKerja $record,
        array $hiddenStatuses = [],
        array $options = [],
        array $forceInputStatuses = [StatusApproval::PENDING],
        $isEdit = false
    ): ?HtmlString {
        $hiddenStatuses = empty($hiddenStatuses)
            ? StatusApproval::hiddenForEditable()
            : $hiddenStatuses;

        $status     = $record->status_approval;
        $isReadOnly = in_array($status, $hiddenStatuses);
        $hasBudget  = $record->anggaranProgramKerja->isNotEmpty();

        $user = Auth::user();

        $idOrganization = $record->id_organization;

        if (!in_array($idOrganization, $user->organizationIds()) && !$user->hasRole('PIC')) {
            return null;
        }

        /**
         * =========================
         * READ ONLY MODE
         * =========================
         */
        if ($isReadOnly) {
            // ❗ Tambahan: read-only + edit → sembunyikan
            if ($isEdit) {
                return null;
            }

            if (! $hasBudget) {
                return null;
            }

            $label = 'Lihat Budget';
        } else {
            /**
             * =========================
             * EDITABLE MODE
             * =========================
             */

            if ($hasBudget) {
                $label = $isEdit ? 'Edit Budget' : 'Lihat Budget';
            } else {
                $label = '+ Input Budget';
            }

            $forceInput = in_array($status, $forceInputStatuses);

            if (! $hasBudget && ! $forceInput && ! $record->canInputBudget()) {
                $label = '+ Input Budget';
            }
        }

        $color      = $options['color'] ?? '#d97706';
        $fontWeight = $options['fontWeight'] ?? '500';

        return new HtmlString("
            <a href='{$record->getAnggaranUrl($isEdit)}'
               style='color: {$color}; text-decoration: none; font-weight: {$fontWeight};'
               onmouseover='this.style.textDecoration=\"underline\"'
               onmouseout='this.style.textDecoration=\"none\"'>
               {$label}
            </a>
        ");
    }
}
