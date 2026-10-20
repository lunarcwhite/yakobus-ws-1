<?php

namespace App\Utils\Formater;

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
                $text .= " (Jadwal beririsan untuk: {$jenjangName})";
            }

            $issues[] = [
                'label' => $label,
                'color' => $color,
                'text'  => $text,
                'type'  => $type,
                'draft_key' => $c['draft_key'] ?? null,
                'event_title' => $c['event_title'] ?? null,
            ];
        }

        return $issues;
    }
}
