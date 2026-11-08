<?php

namespace App\Utils\Formater;

use App\Models\ProgramKerja;

class OutcomeFormatter
{
    /**
     * Format outcomes of a program kerja.
     * - Returns '-' if empty.
     * - Returns outcome text directly if exactly 1 outcome.
     * - Returns numbered list (1. Outcome A\n2. Outcome B) if more than 1 outcome.
     */
    public static function format(ProgramKerja $programKerja): string
    {
        $outcomes = $programKerja->relationLoaded('outcome')
            ? $programKerja->outcome
            : $programKerja->outcome()->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->get();

        $valid = $outcomes->filter(fn($o) => !is_null($o->outcome) && trim((string) $o->outcome) !== '')->values();

        if ($valid->isEmpty()) {
            return '-';
        }

        if ($valid->count() === 1) {
            return trim((string) $valid->first()->outcome);
        }

        return $valid->map(function ($o, $index) {
            return ($index + 1) . '. ' . trim((string) $o->outcome);
        })->implode("\n");
    }
}

