<?php

namespace App\Utils;

class OrganizationIssueListMapper
{
    /**
     * Mengubah output OrganizationApprovalIssueChecker (v2) menjadi list isu
     * (label, color, text) untuk IssuePickerFormHelper.
     *
     * Input minimal:
     * [
     *   'issues' => [
     *     'schedule' => ['has_conflict' => bool, 'conflicts' => [ ... ]],
     *     'renstra' => [...],
     *     'budget' => [...],
     *   ],
     *   'total' => int
     * ]
     */
    public static function make(array $checkerResult): array
    {
        $issues = $checkerResult['issues'] ?? [];

        $list = [];

        /* ======================================================
         | A) SCHEDULE CONFLICTS (ScheduleConflict v2 - flat)
         ====================================================== */
        $schedule = $issues['schedule'] ?? [];
        $conflicts = $schedule['conflicts'] ?? [];

        if (is_array($conflicts) && !empty($conflicts)) {
            // $conflicts = self::dedupConflicts($conflicts);

            foreach ($conflicts as $c) {
                if (!is_array($c)) {
                    continue;
                }

                $type = $c['source_type'] ?? 'other';

                // warna mengikuti kategori konflik terbaru
                $color = match ($type) {
                    'holiday'       => '#dc2626', // merah
                    'foundation'    => '#ea580c', // orange
                    'school_hours'  => '#7c3aed', // ungu
                    'event'         => '#1d4ed8', // biru
                    default         => '#4b5563', // abu
                };

                $label = $c['label'] ?? 'Konflik Jadwal';
                $text  = $c['text'] ?? ($label ?? '');

                // kalau sudah ada formatter v2, kamu bisa bikin text lebih konsisten lewat formatter:
                // $text = ScheduleConflictFormatter::toText($c);

                // Tambahan konteks: bentrok untuk jenjang tertentu (kalau ada)
                $jenjangName = $c['participant_jenjang_name'] ?? null;
                if ($jenjangName) {
                    $text .= " (Bentrok untuk: {$jenjangName})";
                }

                $list[] = [
                    'label' => $text,
                    'color' => $color,
                    'text'  => $text,
                ];
            }
        }

        /* ======================================================
         | B) RENSTRA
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
         | C) BUDGET / PLAFON (HASIL DARI UnitBudgetPlafonGuard)
         ====================================================== */
        if (!empty($issues['budget'])) {
            $budget = $issues['budget'];

            $status  = $budget['status'] ?? '-';
            $message = $budget['message'] ?? 'Status budget tidak diketahui';

            $color = match ($status) {
                'blocked'  => '#b91c1c',  // merah gelap
                'warning'  => '#eab308',  // kuning
                'no_limit' => '#6b7280',  // abu
                'ok'       => '#16a34a',  // hijau
                default    => '#6b7280',
            };

            $label = "[Budget] {$message}";
            $text  = $label;

            // Kalau kamu sudah punya formatter rupiah universal (FormattedAnggaran),
            // kamu bisa pakai itu di sini agar konsisten.
            if (!empty($budget['plafon']) && !empty($budget['total']) && !empty($budget['limit'])) {
                $plafon = $budget['plafon']['idr'] ?? null;
                $total  = $budget['total']['idr'] ?? null;
                $limit  = $budget['limit']['idr'] ?? null;

                $parts = array_filter([
                    $total  ? "Total: {$total}" : null,
                    $plafon ? "Plafon: {$plafon}" : null,
                    $limit  ? "Limit: {$limit}" : null,
                ]);

                if (!empty($parts)) {
                    $text .= '. ' . implode(' | ', $parts);
                }
            }

            $list[] = [
                'label' => $label,
                'color' => $color,
                'text'  => $text,
            ];
        }

        // return self::dedupIssueList($list);
        return $list;
    }

    /**
     * Dedup konflik v2 (biar tidak spam).
     */
    protected static function dedupConflicts(array $conflicts): array
    {
        $seen = [];
        $out = [];

        foreach ($conflicts as $c) {
            if (!is_array($c)) {
                continue;
            }

            $key = implode('|', [
                $c['source_type'] ?? '',
                $c['source_id'] ?? '',
                $c['participant_jenjang_id'] ?? '',
                $c['label'] ?? '',
                $c['text'] ?? '',
            ]);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $out[] = $c;
        }

        return $out;
    }

    /**
     * Dedup final list isu (kalau ada label/text sama).
     */
    protected static function dedupIssueList(array $list): array
    {
        $seen = [];
        $out = [];

        foreach ($list as $item) {
            $key = implode('|', [
                $item['label'] ?? '',
                $item['text'] ?? '',
                $item['color'] ?? '',
            ]);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $out[] = $item;
        }

        return $out;
    }
}


// namespace App\Utils;

// class OrganizationIssueListMapper
// {
//     /**
//      * Mengubah output OrganizationApprovalIssueChecker menjadi list isu
//      * (label, color, text) untuk IssuePickerFormHelper.
//      */
//     public static function make(array $checkerResult): array
//     {
//         $issues = $checkerResult['issues'] ?? [];

//         $list = [];

//         /* ======================================================
//          | A) GLOBAL – FOUNDATION DAYS
//          ====================================================== */
//         foreach (($issues['global']['foundation'] ?? []) as $item) {
//             $programNames = collect($item['programs'] ?? [])
//                 ->pluck('name')
//                 ->implode(', ');

//             $label = "[Foundation Board] {$item['name']} ({$item['start']} sampai {$item['end']})";

//             $text = $programNames
//                 ? "{$label}. Project terdampak: {$programNames}"
//                 : $label;

//             $list[] = [
//                 'label' => $label,
//                 'color' => '#dc2626', // merah
//                 'text'  => $text,
//             ];
//         }

//         /* ======================================================
//          | B) GLOBAL – HOLIDAYS
//          ====================================================== */
//         foreach (($issues['global']['holiday'] ?? []) as $item) {
//             $programNames = collect($item['programs'] ?? [])
//                 ->pluck('name')
//                 ->implode(', ');

//             $label = "[Hari Libur] {$item['name']} ({$item['start']} sampai {$item['end']})";

//             $text = $programNames
//                 ? "{$label}. Project terdampak: {$programNames}"
//                 : $label;

//             $list[] = [
//                 'label' => $label,
//                 'color' => '#ea580c', // orange
//                 'text'  => $text,
//             ];
//         }

//         /* ======================================================
//          | C) RENSTRA
//          ====================================================== */
//         foreach (($issues['renstra'] ?? []) as $r) {
//             $label = "Strategic objectives belum memiliki project: {$r}";

//             $list[] = [
//                 'label' => $label,
//                 'color' => '#6b7280',
//                 'text'  => $label,
//             ];
//         }

//         /* ======================================================
//          | D) INTERNAL CONFLICTS (PROKER vs PROKER)
//          ====================================================== */
//         foreach (($issues['conflicts'] ?? []) as $c) {
//             $a = $c['proker1'] ?? '-';
//             $b = $c['proker2'] ?? '-';

//             $label = "Bentrok Internal: {$a} vs {$b}";

//             $list[] = [
//                 'label' => $label,
//                 'color' => '#4b5563',
//                 'text'  => $label,
//             ];
//         }

//         /* ======================================================
//          | E) BUDGET / PLAFON (HASIL DARI UnitBudgetPlafonGuard)
//          ====================================================== */
//         if (!empty($issues['budget'])) {

//             $budget = $issues['budget'];

//             $status  = $budget['status'] ?? '-';
//             $message = $budget['message'] ?? 'Status budget tidak diketahui';

//             // Tentukan warna berdasar status
//             $color = match ($status) {
//                 'blocked' => '#b91c1c',  // merah gelap
//                 'warning' => '#eab308',  // kuning
//                 'no_limit' => '#6b7280', // abu-abu
//                 'ok' => '#16a34a',        // hijau
//                 default => '#6b7280',
//             };

//             // Bentuk label sederhana
//             $label = "[Budget] {$message}";

//             // Bentuk text lengkap
//             $text = $label;

//             // Jika ada data angkanya (plafon, total, limit)
//             if (!empty($budget['plafon']) && !empty($budget['total'])) {
//                 $text .= ". Total: {$budget['total']['idr']} | Plafon: {$budget['plafon']['idr']} | Limit: {$budget['limit']['idr']}";
//             }

//             $list[] = [
//                 'label' => $label,
//                 'color' => $color,
//                 'text'  => $text,
//             ];
//         }

//         return $list;
//     }
// }
