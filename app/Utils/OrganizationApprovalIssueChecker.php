<?php

namespace App\Utils;

use App\Enums\StatusApproval;
use App\Models\PenjadwalanAktivitas;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TujuanStrategis;
use App\Utils\ScheduleConflict\ScheduleConflictChecker;

class OrganizationApprovalIssueChecker
{
    /**
     * @param  StatusApproval|array<int, StatusApproval>  $status
     */
    public static function execute(int $organizationId, StatusApproval|array $status, ?int $tahun = null): array
    {
        // normalize status => array<int>
        $statuses = is_array($status) ? $status : [$status];
        $statusValues = collect($statuses)
            ->filter(fn($x) => $x instanceof StatusApproval)
            ->map(fn(StatusApproval $s) => $s->value)
            ->values()
            ->all();

        /**
         * 1) Cek plafon
         */
        $plafonCheck = UnitBudgetPlafonGuard::check(
            organizationId: $organizationId,
            tahun: $tahun,
            stretchPercent: 5.0,
        );

        /**
         * 2) Schedule conflicts (Proker-Event + Aktivitas)
         */
        $mySchedules = TanggalPelaksanaanKegiatan::query()
            ->whereHas(
                'programKerja',
                fn($q) => $q
                    ->where('id_organization', $organizationId)
                    ->when(!empty($statusValues), fn($qq) => $qq->whereIn('status_approval', $statusValues))
            )
            ->with([
                'programKerja.kategoriOutcome.penjadwalanKategori',
                'sasaranPeserta.jenjang',
                'programKerja:id,nama_program_kerja,status_approval,id_organization',
            ])
            ->get();

        $activities = PenjadwalanAktivitas::query()
            ->where('created_by', $organizationId)
            ->with([
                'kategori_relation',
                'sasaranPesertaEvent.jenjang',
                'unit',
                'biWeeklyDatesEvent',
            ])
            ->get();

        $issues = [
            'schedule' => [
                'has_conflict' => false,
                'conflicts' => [], // flat conflicts v2
            ],
            'renstra' => [],
            'budget' => $plafonCheck,
        ];

        $checker = app(ScheduleConflictChecker::class);
        $allConflicts = [];

        // Proker-event conflicts (dengan status scopes)
        foreach ($mySchedules as $event) {
            $res = $checker->check(
                event: $event,
                bufferMinutes: 0,
                allowedProgramStatuses: $statuses // bisa multi status
            );

            foreach (($res['conflicts'] ?? []) as $c) {
                if (is_array($c)) $allConflicts[] = $c;
            }
        }

        // Aktivitas conflicts (aktivitas vs aktivitas + vs proker-event sesuai status scopes)
        foreach ($activities as $act) {
            $res = $checker->checkActivity(
                activity: $act,
                bufferMinutes: 0,
                allowedProgramStatuses: $statuses // filter proker-event kandidat berdasarkan status
            );

            foreach (($res['conflicts'] ?? []) as $c) {
                if (is_array($c)) $allConflicts[] = $c;
            }
        }

        $allConflicts = self::dedupConflicts($allConflicts);

        $issues['schedule'] = [
            'has_conflict' => count($allConflicts) > 0,
            'conflicts' => $allConflicts,
        ];

        /**
         * 3) Renstra missing (mengikuti status scopes yang sama)
         */
        $missingRenstra = TujuanStrategis::whereDoesntHave(
            'programKerja',
            fn($q) => $q
                ->where('id_organization', $organizationId)
                ->when(!empty($statusValues), fn($qq) => $qq->whereIn('status_approval', $statusValues))
        )
            ->pluck('tujuan_strategis')
            ->unique()
            ->values()
            ->all();

        $issues['renstra'] = $missingRenstra;

        /**
         * 4) Total issues (tanpa budget)
         */
        $total = count($issues['schedule']['conflicts']) + count($issues['renstra']);

        return [
            'total' => $total,
            'issues' => $issues,
        ];
    }

    protected static function dedupConflicts(array $conflicts): array
    {
        $seen = [];
        $out = [];

        foreach ($conflicts as $c) {
            $key = implode('|', [
                $c['source_type'] ?? '',
                $c['source_id'] ?? '',
                $c['participant_jenjang_id'] ?? '',
                $c['label'] ?? '',
                $c['text'] ?? '',
            ]);

            if (isset($seen[$key])) continue;

            $seen[$key] = true;
            $out[] = $c;
        }

        return $out;
    }
}


//dibawah ini sudah versi scheduleconflictchecker 2
// namespace App\Utils;

// use App\Enums\StatusApproval;
// use App\Models\TanggalPelaksanaanKegiatan;
// use App\Models\TujuanStrategis;
// use App\Utils\ScheduleConflict\ScheduleConflictChecker;

// class OrganizationApprovalIssueChecker
// {
//     /**
//      * @param StatusApproval|array<int, StatusApproval> $status
//      */
//     public static function execute(int $organizationId, StatusApproval|array $status, ?int $tahun = null): array
//     {
//         /**
//          * ===============================
//          * 1. Cek batas plafon
//          * ===============================
//          */
//         $plafonCheck = UnitBudgetPlafonGuard::check(
//             organizationId: $organizationId,
//             tahun: $tahun,
//             stretchPercent: 5.0,
//         );

//         /**
//          * ===============================
//          * 2. Cek jadwal & konflik (ScheduleConflict v2)
//          * ===============================
//          */
//         $statusValues = self::normalizeStatuses($status);

//         $mySchedules = TanggalPelaksanaanKegiatan::query()
//             ->whereHas(
//                 'programKerja',
//                 fn($q) => $q
//                     ->where('id_organization', $organizationId)
//                     ->whereIn('status_approval', $statusValues)
//             )
//             ->with([
//                 'programKerja.kategoriOutcome.penjadwalanKategori',
//                 'sasaranPeserta.jenjang',
//             ])
//             ->get();


//         $issues = [
//             'schedule' => [
//                 'has_conflict' => false,
//                 'conflicts' => [], // list conflicts v2 (flat)
//             ],
//             'renstra' => [],
//             'budget' => $plafonCheck,
//         ];

//         if ($mySchedules->isNotEmpty()) {
//             $allConflicts = [];
//             $checker = app(ScheduleConflictChecker::class);

//             // ✅ blocker status untuk kandidat event lain
//             // - kamu minta status ditentukan dari enum -> di sini kita pakai $status yg dipassing

//             $allowedStatuses = is_array($status) ? $status : [$status];

//             foreach ($mySchedules as $event) {
//                 $res = $checker->check(
//                     event: $event,
//                     bufferMinutes: 0,
//                     allowedProgramStatuses: $allowedStatuses
//                 );

//                 foreach (($res['conflicts'] ?? []) as $c) {
//                     if (is_array($c)) {
//                         $allConflicts[] = $c;
//                     }
//                 }
//             }


//             $allConflicts = self::dedupConflicts($allConflicts);

//             $issues['schedule'] = [
//                 'has_conflict' => count($allConflicts) > 0,
//                 'conflicts' => $allConflicts,
//             ];
//         }

//         /**
//          * ===============================
//          * 3. Cek Renstra yang belum terisi
//          * ===============================
//          */
//         $missingRenstra = TujuanStrategis::whereDoesntHave(
//             'programKerja',
//             fn($q) => $q
//                 ->where('id_organization', $organizationId)
//                 ->whereIn('status_approval', $statusValues)
//         )
//             ->pluck('tujuan_strategis')
//             ->unique()
//             ->values()
//             ->all();


//         $issues['renstra'] = $missingRenstra;

//         /**
//          * ===============================
//          * 4. Total Issues (tanpa budget)
//          * ===============================
//          */
//         $total = count($issues['schedule']['conflicts']) + count($issues['renstra']);

//         return [
//             'total' => $total,
//             'issues' => $issues,
//         ];
//     }

//     /**
//      * Dedup konflik v2 (mirip yang kamu lakukan di mapper).
//      */
//     protected static function dedupConflicts(array $conflicts): array
//     {
//         $seen = [];
//         $out = [];

//         foreach ($conflicts as $c) {
//             $key = implode('|', [
//                 $c['source_type'] ?? '',
//                 $c['source_id'] ?? '',
//                 $c['participant_jenjang_id'] ?? '',
//                 $c['label'] ?? '',
//                 $c['text'] ?? '',
//             ]);

//             if (isset($seen[$key])) {
//                 continue;
//             }

//             $seen[$key] = true;
//             $out[] = $c;
//         }

//         return $out;
//     }

//     /**
//      * @param StatusApproval|array<int, StatusApproval> $status
//      * @return array<int, int>
//      */
//     protected static function normalizeStatuses(StatusApproval|array $status): array
//     {
//         $arr = is_array($status) ? $status : [$status];

//         $values = [];
//         foreach ($arr as $s) {
//             if ($s instanceof StatusApproval) {
//                 $values[] = $s->value;
//             }
//         }

//         return array_values(array_unique($values));
//     }
// }



//dibawah ini pake versi scheduleconflictchecker 1


// namespace App\Utils;

// use App\Enums\StatusApproval;
// use App\Models\ProgramKerja;
// use App\Models\TanggalPelaksanaanKegiatan;
// use App\Models\TujuanStrategis;

// class OrganizationApprovalIssueChecker
// {
//     public static function execute(int $organizationId, StatusApproval $status, ?int $tahun = null): array
//     {
//         /**
//          * ===============================
//          * 1. Cek batas plafon
//          * ===============================
//          */
//         $plafonCheck = UnitBudgetPlafonGuard::check(
//             organizationId: $organizationId,
//             tahun: $tahun,
//             stretchPercent: 5.0,
//         );

//         /**
//          * ===============================
//          * 2. Cek jadwal & konflik
//          * ===============================
//          */
//         $mySchedules = TanggalPelaksanaanKegiatan::query()
//             ->whereHas(
//                 'programKerja',
//                 fn($q) => $q
//                     ->where('id_organization', $organizationId)
//                     ->where('status_approval', $status)
//             )
//             ->with('programKerja:id,nama_program_kerja,id_organization')
//             ->get();

//         $programs = ProgramKerja::query()
//             ->where('id_organization', $organizationId)
//             ->where('status_approval', $status)
//             ->with('tanggalPelaksanaanKegiatan')
//             ->get();

//         $issues = [
//             'global' => [
//                 'foundation' => [],
//                 'holiday' => [],
//             ],
//             'conflicts' => [],
//             'renstra' => [],
//             'budget' => $plafonCheck,
//         ];

//         if ($mySchedules->isNotEmpty()) {
//             $checker = (new ScheduleConflictChecker())
//                 ->setActivities($mySchedules)
//                 ->setOrganizationId($organizationId)
//                 ->setStatusScopes([$status]);

//             $conf = $checker->check();

//             $impact = ScheduleConflictImpactMapper::execute(
//                 foundations: $conf['foundations'] ?? collect(),
//                 holidays: $conf['holidays'] ?? collect(),
//                 programs: $programs
//             );

//             $issues['global']['foundation'] = $impact['foundations'] ?? [];
//             $issues['global']['holiday'] = $impact['holidays'] ?? [];

//             $issues['conflicts'] = ScheduleConflictPairBuilder::execute($mySchedules);
//         }

//         /**
//          * ===============================
//          * 3. Cek Renstra yang belum terisi
//          * ===============================
//          */
//         $missingRenstra = TujuanStrategis::whereDoesntHave(
//             'programKerja',
//             fn($q) => $q
//                 ->where('id_organization', $organizationId)
//                 ->where('status_approval', $status)
//         )
//             ->pluck('tujuan_strategis')
//             ->unique()
//             ->values()
//             ->all();

//         $issues['renstra'] = $missingRenstra;

//         /**
//          * ===============================
//          * 4. Total Issues (tanpa budget)
//          * ===============================
//          */
//         $total =
//             count($issues['global']['foundation'])
//             + count($issues['global']['holiday'])
//             + count($issues['conflicts'])
//             + count($issues['renstra']);

//         return [
//             'total' => $total,
//             'issues' => $issues,
//         ];
//     }
// }
