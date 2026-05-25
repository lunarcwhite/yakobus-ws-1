<?php

namespace App\Utils\Penjadwalan;

use Carbon\Carbon;

class GenerateStudyScheduleUtils
{
    public static function generateSchedulesList(?string $start, ?string $end, float $durasi, array $breaks = []): array
    {
        if (! $start || ! $end || $durasi <= 0) {
            return [];
        }

        $s = Carbon::parse($start);
        $e = Carbon::parse($end);
        $generatedList = [];
        $currentStart = $s->copy();

        // Format breaks for easy comparison
        $formattedBreaks = array_map(function ($b) {
            return [
                'start' => Carbon::parse($b['jam_mulai']),
                'end' => Carbon::parse($b['jam_selesai']),
            ];
        }, array_filter($breaks, fn ($b) => ! empty($b['jam_mulai']) && ! empty($b['jam_selesai'])));

        while ($currentStart->copy()->addMinutes($durasi)->lessThanOrEqualTo($e)) {
            // Check if current time falls within a break, if so, fast-forward to the end of the break
            foreach ($formattedBreaks as $break) {
                if ($currentStart->greaterThanOrEqualTo($break['start']) && $currentStart->lessThan($break['end'])) {
                    $currentStart = $break['end']->copy();
                }
            }

            $currentEnd = $currentStart->copy()->addMinutes($durasi);

            // Break the loop if skipping the break pushes us past the end time
            if ($currentEnd->greaterThan($e)) {
                break;
            }

            // Filament handles array states nicely if you just push flat arrays (it generates UUIDs automatically)
            $generatedList[] = [
                'jam_mulai' => $currentStart->format('H:i:s'),
                'jam_selesai' => $currentEnd->format('H:i:s'),
            ];

            $currentStart = $currentEnd->copy();
        }

        return $generatedList;
    }
}
