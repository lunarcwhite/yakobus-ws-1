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

        // ✅ Ambil raw conflicts dari terbaru
        $raw = app(DraftProgramKerjaScheduleConflict::class)
            ->executeRaw(state: $state, excludeEventId: null, bufferMinutes: 0);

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
                $line .= " (Bentrok untuk: {$c['participant_jenjang_name']})";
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


// namespace App\Utils\ProgramKerja;

// use App\Models\ProgramKerja;
// use App\Utils\Formater\ProjectIssueListMapper;
// use Illuminate\Support\HtmlString;

// class ValidasiJadwalHelper
// {
//     /**
//      * Render HTML validasi jadwal (Aman / Bentrok) untuk ProgramKerja.
//      * Universal: bisa dipakai di Table column, Infolist, atau view biasa.
//      *
//      * @param  mixed  $user  auth user (untuk rule status PLH)
//      */
//     public static function render(
//         ProgramKerja $record,
//         $user,
//         array $options = []
//     ): HtmlString|string {

//         $user?->hasRole('PLH') ?? false;

//         $mySchedules = $record->tanggalPelaksanaanKegiatan;

//         if ($mySchedules->isEmpty()) {
//             return $options['empty'] ?? '<span class="text-gray-400 text-xs">-</span>';
//         }

//         // Ambil raw schedule conflict
//         $data = $record->getScheduleConflictAlert(global: true, asHtml: false);

//         $hasConflict =
//             $data['foundations']->isNotEmpty()
//             || $data['holidays']->isNotEmpty()
//             || $data['programs']->isNotEmpty();

//         if (! $hasConflict) {
//             return $options['safeHtml'] ?? '
//             <div style="color:#16a34a;font-weight:600;font-size:0.75rem;
//                         background:#dcfce7;padding:2px 6px;border-radius:4px;
//                         border:1px solid #86efac;display:inline-block;">
//                 Aman
//             </div>';
//         }

//         //Ambil semua isu konflik lewat converter
//         $issuesList = ProjectIssueListMapper::make($data);

//         //Build tooltip text
//         $detailText = "Detail overlap: {$data['range_string']}\n";

//         foreach ($issuesList as $issue) {
//             $detailText .= "- {$issue['text']}\n";
//         }

//         $detailEscaped = e($detailText);

//         //HTML Tooltip
//         return new HtmlString("
//         <span
//             title=\"{$detailEscaped}\"
//             style=\"
//                 display:inline-flex;
//                 align-items:center;
//                 gap:6px;
//                 padding:2px 8px;
//                 font-size:12px;
//                 font-weight:700;
//                 cursor:help;
//                 background:#fee2e2;
//                 color:#b91c1c;
//                 border:1px solid #fca5a5;
//                 border-radius:4px;
//             \"
//         >
//             <span style=\"font-size:12px;\">⚠</span>
//             Date Overlap
//         </span>
//     ");
//     }
// }

//         <?php

// namespace App\Utils\ProgramKerja;

// use App\Enums\StatusApproval;
// use App\Models\ProgramKerja;
// use App\Utils\ScheduleConflict\ScheduleConflictChecker;
// use Illuminate\Support\HtmlString;

// class ValidasiJadwalHelper
// {
//     /**
//      * Render HTML validasi jadwal (Aman / Bentrok) untuk ProgramKerja.
//      * Universal: bisa dipakai di Table column, Infolist, atau view biasa.
//      *
//      * @param  mixed  $user  auth user (untuk rule status PLH)
//      */
//     public static function render(
//         ProgramKerja $record,
//         $user,
//         array $options = []
//     ): HtmlString|string {
//         $mySchedules = $record->tanggalPelaksanaanKegiatan;

//         if ($mySchedules->isEmpty()) {
//             return $options['empty'] ?? '<span class="text-gray-400 text-xs">-</span>';
//         }

//         $isPlh = $user?->hasRole('PLH') ?? false;

//         // Status scope sesuai logika validasi_jadwal lama
//         $statusScopes = $options['statusScopes'] ?? array_filter([
//             StatusApproval::DIAJUKAN,
//             $isPlh ? StatusApproval::DIAJUKAN_KE_PLH : null,
//         ]);

//         $data = (new ScheduleConflictChecker())
//             ->setActivities($mySchedules)
//             ->ignoreRecordId($record->id)
//             ->setStatusScopes($statusScopes)
//             ->checkProgramsGlobally(true) // PENTING: tidak membatasi organisasi
//             ->check();

//         $hasConflict =
//             ($data['foundations']->isNotEmpty())
//             || ($data['holidays']->isNotEmpty())
//             || ($data['programs']->isNotEmpty());

//         if (! $hasConflict) {
//             return $options['safeHtml'] ?? '<div style="color: #16a34a; font-weight: 600; font-size: 0.75rem; background: #dcfce7; padding: 2px 6px; border-radius: 4px; display:inline-block; border: 1px solid #86efac;">Aman</div>';
//         }

//         // Build list (mimic tampilan lama)
//         $holidayConflicts = $data['holidays']
//             ->map(fn($h) => "Hari libur: {$h->name}")
//             ->unique()
//             ->values()
//             ->all();

//         $foundationConflicts = $data['foundations']
//             ->map(fn($f) => "Tanggal penting Foundation Board: {$f->name}")
//             ->unique()
//             ->values()
//             ->all();

//         $conflictNames = $data['programs']
//             ->map(function ($p) use ($record) {
//                 $name = $p->nama_program_kerja;

//                 $otherOrgId = $p->id_organization;
//                 $otherOrgName = $p->organization->nama_organization ?? '-';

//                 if ($otherOrgId != $record->id_organization) {
//                     return $name . " <span style='color: #b91c1c; font-size: 0.7rem;'>(Unit/division: {$otherOrgName})</span>";
//                 }

//                 return $name . " <span style='color: #4b5563; font-size: 0.7rem;'>(Internal)</span>";
//             })
//             ->unique()
//             ->values()
//             ->all();

//         // $html = '<div style="font-size: 0.75rem;">';
//         // $html .= '<span style="color: #dc2626; font-weight: bold; display: block; margin-bottom: 2px;">⚠️ Bentrok tanggal:</span>';
//         // $html .= '<ul style="list-style-type: disc; padding-left: 14px; margin: 0; color: #7f1d1d;">';

//         // // Foundation (priority)
//         // foreach ($foundationConflicts as $name) {
//         //     $html .= "<li style='margin-bottom: 1px; line-height: 1.2; font-weight: 600;'>{$name}</li>";
//         // }

//         // // Holiday
//         // foreach ($holidayConflicts as $name) {
//         //     $html .= "<li style='margin-bottom: 1px; line-height: 1.2; color: #ea580c;'>{$name}</li>";
//         // }

//         // // Programs
//         // foreach ($conflictNames as $name) {
//         //     $html .= "<li style='margin-bottom: 1px; line-height: 1.2;'>{$name}</li>";
//         // }

//         // $html .= '</ul></div>';

//         // return new HtmlString($html);
//         // Bangun teks multiline untuk tooltip
//         $detailText = "Detail:\n";

//         foreach ($foundationConflicts as $item) {
//             $detailText .= "- {$item}\n";
//         }

//         foreach ($holidayConflicts as $item) {
//             $detailText .= "- {$item}\n";
//         }

//         foreach ($conflictNames as $item) {
//             // hilangkan tag HTML karena title="" tidak boleh mengandung markup
//             $plain = strip_tags($item);
//             $detailText .= "- {$plain}\n";
//         }

//         // Escape untuk atribut title
//         $detailEscaped = e($detailText);

//         // Kembalikan komponen tooltip
//         return new HtmlString("
//             <span
//                 title=\"{$detailEscaped}\"
//                 style=\"
//                     display:inline-flex;
//                     align-items:center;
//                     gap:6px;
//                     padding:2px 8px;
//                     font-size:12px;
//                     font-weight:700;
//                     cursor:help;
//                     background:#fee2e2;
//                     color:#b91c1c;
//                     border:1px solid #fca5a5;
//                     border-radius:4px;
//                 \"
//             >
//                 <span style=\"font-size:12px;\">⚠</span>
//                 Overlap
//             </span>
//         ");
//     }
// }
