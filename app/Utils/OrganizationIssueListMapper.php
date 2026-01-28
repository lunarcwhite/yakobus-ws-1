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

            $label = "[Foundation Board] {$item['name']} ({$item['start']} sampai {$item['end']})";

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

            $label = "[Hari Libur] {$item['name']} ({$item['start']} sampai {$item['end']})";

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

        /* ======================================================
         | E) BUDGET / PLAFON (HASIL DARI UnitBudgetPlafonGuard)
         ====================================================== */
        if (!empty($issues['budget'])) {

            $budget = $issues['budget'];

            $status  = $budget['status'] ?? '-';
            $message = $budget['message'] ?? 'Status budget tidak diketahui';

            // Tentukan warna berdasar status
            $color = match ($status) {
                'blocked' => '#b91c1c',  // merah gelap
                'warning' => '#eab308',  // kuning
                'no_limit' => '#6b7280', // abu-abu
                'ok' => '#16a34a',        // hijau
                default => '#6b7280',
            };

            // Bentuk label sederhana
            $label = "[Budget] {$message}";

            // Bentuk text lengkap
            $text = $label;

            // Jika ada data angkanya (plafon, total, limit)
            if (!empty($budget['plafon']) && !empty($budget['total'])) {
                $text .= ". Total: {$budget['total']['idr']} | Plafon: {$budget['plafon']['idr']} | Limit: {$budget['limit']['idr']}";
            }

            $list[] = [
                'label' => $label,
                'color' => $color,
                'text'  => $text,
            ];
        }

        return $list;
    }
}
