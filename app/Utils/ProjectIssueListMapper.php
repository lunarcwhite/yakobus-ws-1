<?php

namespace App\Utils;

use Illuminate\Support\Collection;

class ProjectIssueListMapper
{
    public static function make(array $conflicts): array
    {
        $issues = [];

        // Foundation
        foreach ($conflicts['foundations'] ?? [] as $item) {
            $range = ScheduleConflictChecker::formatRange($item->start_date, $item->end_date);

            $issues[] = [
                'label' => "Foundation board important day: {$item->name}",
                'color' => '#b45309',
                'text'  => "Tanggal event overlap dengan foundation board important day '{$item->name}' pada {$range}.",
            ];
        }

        // Program
        foreach ($conflicts['programs'] ?? [] as $item) {
            $range = ScheduleConflictChecker::formatRange($item->real_start_date, $item->real_end_date);
            $orgLabel = $item->origin_label;  // sudah dibawa dari checker
            $text = "Tanggal event overlap dengan project '{$item->nama_program_kerja}' ({$range}) [{$orgLabel}]";

            $issues[] = [
                'label' => "Project: {$item->nama_program_kerja}",
                'color' => '#1d4ed8',
                'text'  => $text,
            ];
        }

        // Holiday
        foreach ($conflicts['holidays'] ?? [] as $item) {
            $range = ScheduleConflictChecker::formatRange($item->start_date, $item->end_date);

            $issues[] = [
                'label' => "Hari Libur: {$item->name}",
                'color' => '#dc2626',
                'text'  => "Tanggal event overlap dengan hari libur '{$item->name}' pada {$range}.",
            ];
        }

        return $issues;
    }
}
