<?php

namespace App\Utils;

class OrganizationIssueListMapper
{
    /**
     * Mengubah output OrganizationApprovalIssueChecker menjadi list isu
     * (label, color, text) untuk IssuePickerFormHelper.
     */
    public static function make(array $checkerResult): array
    {
        $issues = $checkerResult['issues'] ?? [];

        $list = [];

        /* ======================================================
         | A) GLOBAL – FOUNDATION DAYS
         ====================================================== */
        foreach (($issues['global']['foundation'] ?? []) as $item) {
            $programNames = collect($item['programs'] ?? [])
                ->pluck('name')
                ->implode(', ');

            $label = "[Foundation Board] {$item['name']} ({$item['start']} – {$item['end']})";

            $text = $programNames
                ? "{$label}. Project terdampak: {$programNames}"
                : $label;

            $list[] = [
                'label' => $label,
                'color' => '#dc2626', // merah
                'text'  => $text,
            ];
        }

        /* ======================================================
         | B) GLOBAL – HOLIDAYS
         ====================================================== */
        foreach (($issues['global']['holiday'] ?? []) as $item) {
            $programNames = collect($item['programs'] ?? [])
                ->pluck('name')
                ->implode(', ');

            $label = "[Hari Libur] {$item['name']} ({$item['start']} – {$item['end']})";

            $text = $programNames
                ? "{$label}. Project terdampak: {$programNames}"
                : $label;

            $list[] = [
                'label' => $label,
                'color' => '#ea580c', // orange
                'text'  => $text,
            ];
        }

        /* ======================================================
         | C) RENSTRA
         ====================================================== */
        foreach (($issues['renstra'] ?? []) as $r) {
            $label = "Strategic objectives belum memiliki project: {$r}";

            $list[] = [
                'label' => $label,
                'color' => '#6b7280',
                'text'  => $label,
            ];
        }

        /* ======================================================
         | D) INTERNAL CONFLICTS (PROKER vs PROKER)
         ====================================================== */
        foreach (($issues['conflicts'] ?? []) as $c) {
            $a = $c['proker1'] ?? '-';
            $b = $c['proker2'] ?? '-';

            $label = "Bentrok Internal: {$a} vs {$b}";

            $list[] = [
                'label' => $label,
                'color' => '#4b5563',
                'text'  => $label,
            ];
        }

        return $list;
    }
}
