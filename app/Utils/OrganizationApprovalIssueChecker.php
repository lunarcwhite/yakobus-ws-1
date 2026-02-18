<?php

namespace App\Utils;

use App\Enums\StatusApproval;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TujuanStrategis;
use App\Utils\ScheduleConflict\ScheduleConflictChecker;

class OrganizationApprovalIssueChecker
{
    /**
     * @param StatusApproval|array<int, StatusApproval> $status
     */
    public static function execute(int $organizationId, StatusApproval|array $status, ?int $tahun = null): array
    {
        /**
         * ===============================
         * 1. Cek batas plafon
         * ===============================
         */
        $plafonCheck = UnitBudgetPlafonGuard::check(
            organizationId: $organizationId,
            tahun: $tahun,
            stretchPercent: 5.0,
        );

        /**
         * ===============================
         * 2. Cek jadwal & konflik (ScheduleConflict v2)
         * ===============================
         */
        $statusValues = self::normalizeStatuses($status);

        $mySchedules = TanggalPelaksanaanKegiatan::query()
            ->whereHas(
                'programKerja',
                fn($q) => $q
                    ->where('id_organization', $organizationId)
                    ->whereIn('status_approval', $statusValues)
            )
            ->with([
                'programKerja.kategoriOutcome.penjadwalanKategori',
                'sasaranPeserta.jenjang',
            ])
            ->get();


        $issues = [
            'schedule' => [
                'has_conflict' => false,
                'conflicts' => [], // list conflicts v2 (flat)
            ],
            'renstra' => [],
            'budget' => $plafonCheck,
        ];

        if ($mySchedules->isNotEmpty()) {
            $allConflicts = [];
            $checker = app(ScheduleConflictChecker::class);

            // ✅ blocker status untuk kandidat event lain
            // - kamu minta status ditentukan dari enum -> di sini kita pakai $status yg dipassing

            $allowedStatuses = is_array($status) ? $status : [$status];

            foreach ($mySchedules as $event) {
                $res = $checker->check(
                    event: $event,
                    bufferMinutes: 0,
                    allowedProgramStatuses: $allowedStatuses
                );

                foreach (($res['conflicts'] ?? []) as $c) {
                    if (is_array($c)) {
                        $allConflicts[] = $c;
                    }
                }
            }


            $allConflicts = self::dedupConflicts($allConflicts);

            $issues['schedule'] = [
                'has_conflict' => count($allConflicts) > 0,
                'conflicts' => $allConflicts,
            ];
        }

        /**
         * ===============================
         * 3. Cek Renstra yang belum terisi
         * ===============================
         */
        $missingRenstra = TujuanStrategis::whereDoesntHave(
            'programKerja',
            fn($q) => $q
                ->where('id_organization', $organizationId)
                ->whereIn('status_approval', $statusValues)
        )
            ->pluck('tujuan_strategis')
            ->unique()
            ->values()
            ->all();


        $issues['renstra'] = $missingRenstra;

        /**
         * ===============================
         * 4. Total Issues (tanpa budget)
         * ===============================
         */
        $total = count($issues['schedule']['conflicts']) + count($issues['renstra']);

        return [
            'total' => $total,
            'issues' => $issues,
        ];
    }

    /**
     * Dedup konflik v2 (mirip yang kamu lakukan di mapper).
     */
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

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $out[] = $c;
        }

        return $out;
    }

    /**
     * @param StatusApproval|array<int, StatusApproval> $status
     * @return array<int, int>
     */
    protected static function normalizeStatuses(StatusApproval|array $status): array
    {
        $arr = is_array($status) ? $status : [$status];

        $values = [];
        foreach ($arr as $s) {
            if ($s instanceof StatusApproval) {
                $values[] = $s->value;
            }
        }

        return array_values(array_unique($values));
    }
}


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
