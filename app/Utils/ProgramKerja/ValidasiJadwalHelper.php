<?php

namespace App\Utils\ProgramKerja;

use App\Models\ProgramKerja;
use App\Utils\ScheduleConflict\DraftProgramKerjaScheduleConflict;
use Illuminate\Support\HtmlString;

class ValidasiJadwalHelper
{
    public static function render(
        ProgramKerja $record,
        $user,
        array $options = []
    ): HtmlString|string {

        $user?->hasRole('PLH') ?? false;

        $mySchedules = $record->tanggalPelaksanaanKegiatan;

        if ($mySchedules->isEmpty()) {
            return $options['empty'] ?? '<span class="text-gray-400 text-xs">-</span>';
        }

        // ✅ Reuse state builder DB→state yang kemarin kita buat
        $state = $record->toScheduleConflictState();

        // ✅ Ambil raw conflicts dari cache terbaru (100% konsisten & instan)
        $raw = app(DraftProgramKerjaScheduleConflict::class)
            ->getCachedConflicts($record);

        $hasConflict = (bool) ($raw['has_conflict'] ?? false);

        if (! $hasConflict) {
            return $options['safeHtml'] ?? '
            <div style="color:#16a34a;font-weight:600;font-size:0.75rem;
                        background:#dcfce7;padding:2px 6px;border-radius:4px;
                        border:1px solid #86efac;display:inline-block;">
                Aman
            </div>';
        }

        $conflicts = $raw['conflicts'] ?? [];

        // Tooltip text
        $detailText = "Detail konflik:\n";

        foreach ($conflicts as $c) {
            if (!is_array($c)) continue;

            $line = $c['text'] ?? ($c['label'] ?? '-');

            if (!empty($c['participant_jenjang_name'])) {
                $line .= " (Jadwal beririsan untuk: {$c['participant_jenjang_name']})";
            }

            $detailText .= "- {$line}\n";
        }

        $detailEscaped = e($detailText);

        return new HtmlString("
        <span
            title=\"{$detailEscaped}\"
            style=\"
                display:inline-flex;
                align-items:center;
                gap:6px;
                padding:2px 8px;
                font-size:12px;
                font-weight:700;
                cursor:help;
                background:#fee2e2;
                color:#b91c1c;
                border:1px solid #fca5a5;
                border-radius:4px;
            \"
        >
            <span style=\"font-size:12px;\">⚠</span>
            Date Overlap
        </span>
    ");
    }
}
