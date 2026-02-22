<?php

namespace App\Utils;

class ProjectIssueListMapper
{
    /**
     * Input:
     * - $conflicts bisa berupa:
     *   A) result checker v2: ['has_conflict' => bool, 'conflicts' => [...]]
     *   B) langsung list conflicts: [...]
     *
     * Output:
     * - list isu: [ ['label' => ..., 'color' => ..., 'text' => ...], ... ]
     */
    public static function make(array $conflicts): array
    {
        $items = $conflicts['conflicts'] ?? $conflicts;

        if (!is_array($items)) {
            return [];
        }

        $issues = [];

        foreach ($items as $c) {
            if (!is_array($c)) {
                continue;
            }

            $type = $c['source_type'] ?? 'other';

            // Warna mengikuti kategori konflik terbaru (+ activity)
            $color = match ($type) {
                'holiday'       => '#dc2626', // merah
                'foundation'    => '#ea580c', // orange
                'school_hours'  => '#7c3aed', // ungu
                'event'         => '#1d4ed8', // biru
                'activity'      => '#0f766e', // teal (Aktivitas)
                default         => '#4b5563', // abu
            };

            $label = $c['label'] ?? match ($type) {
                'activity' => 'Konflik Aktivitas',
                default => 'Konflik Jadwal',
            };

            $text  = $c['text'] ?? '';

            // Tambahan konteks: bentrok untuk jenjang tertentu (kalau ada)
            $jenjangName = $c['participant_jenjang_name'] ?? null;
            if ($jenjangName) {
                $text .= " (Bentrok untuk: {$jenjangName})";
            }

            $issues[] = [
                'label' => $label,
                'color' => $color,
                'text'  => $text,
            ];
        }

        return $issues;
    }
}


// namespace App\Utils;

// class ProjectIssueListMapper
// {
//     /**
//      * Input:
//      * - $conflicts bisa berupa:
//      *   A) result checker v2: ['has_conflict' => bool, 'conflicts' => [...]]
//      *   B) langsung list conflicts: [...]
//      *
//      * Output:
//      * - list isu: [ ['label' => ..., 'color' => ..., 'text' => ...], ... ]
//      */
//     public static function make(array $conflicts): array
//     {
//         // Support kalau yang dikirim adalah result checker: ['conflicts' => [...] ]
//         $items = $conflicts['conflicts'] ?? $conflicts;

//         if (!is_array($items)) {
//             return [];
//         }

//         $issues = [];

//         foreach ($items as $c) {
//             if (!is_array($c)) {
//                 continue;
//             }

//             $type = $c['source_type'] ?? 'other';

//             // Warna mengikuti kategori konflik terbaru
//             $color = match ($type) {
//                 'holiday'       => '#dc2626', // merah
//                 'foundation'    => '#ea580c', // orange
//                 'school_hours'  => '#7c3aed', // ungu
//                 'event'         => '#1d4ed8', // biru
//                 default         => '#4b5563', // abu
//             };

//             $label = $c['text'] ?? 'Konflik Jadwal';


//             $text  = $c['text'] ?? '';

//             // Tambahan konteks: bentrok untuk jenjang tertentu (kalau ada)
//             $jenjangName = $c['participant_jenjang_name'] ?? null;
//             if ($jenjangName) {
//                 $text .= " (Bentrok untuk: {$jenjangName})";
//             }

//             $issues[] = [
//                 'label' => $label,
//                 'color' => $color,
//                 'text'  => $text,
//             ];
//         }

//         return $issues;
//     }
// }



// namespace App\Utils;

// use Illuminate\Support\Collection;

// class ProjectIssueListMapper
// {
//     public static function make(array $conflicts): array
//     {
//         $issues = [];

//         // Foundation
//         foreach ($conflicts['foundations'] ?? [] as $item) {
//             $range = FormatRangeTanggal::format($item->start_date, $item->end_date);

//             $issues[] = [
//                 'label' => "Foundation board important day: {$item->name}",
//                 'color' => '#b45309',
//                 'text'  => "Tanggal event overlap dengan foundation board important day '{$item->name}' pada {$range}.",
//             ];
//         }

//         // Program
//         foreach ($conflicts['programs'] ?? [] as $item) {
//             $range = FormatRangeTanggal::format($item->real_start_date, $item->real_end_date);
//             $orgLabel = $item->origin_label;  // sudah dibawa dari checker
//             $text = "Tanggal event overlap dengan project '{$item->nama_program_kerja}' ({$range}) [{$orgLabel}]";

//             $issues[] = [
//                 'label' => "Project: {$item->nama_program_kerja}",
//                 'color' => '#1d4ed8',
//                 'text'  => $text,
//             ];
//         }

//         // Holiday
//         foreach ($conflicts['holidays'] ?? [] as $item) {
//             $range = FormatRangeTanggal::format($item->start_date, $item->end_date);

//             $issues[] = [
//                 'label' => "Hari Libur: {$item->name}",
//                 'color' => '#dc2626',
//                 'text'  => "Tanggal event overlap dengan hari libur '{$item->name}' pada {$range}.",
//             ];
//         }

//         return $issues;
//     }
// }
