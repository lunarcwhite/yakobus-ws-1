<?php

namespace App\Utils;

use App\Enums\StatusApproval;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TujuanStrategis;

class OrganizationApprovalIssueChecker
{
    public static function execute(int $organizationId, StatusApproval $status, ?int $tahun = null): array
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
         * 2. Cek jadwal & konflik
         * ===============================
         */
        $mySchedules = TanggalPelaksanaanKegiatan::query()
            ->whereHas(
                'programKerja',
                fn($q) => $q
                    ->where('id_organization', $organizationId)
                    ->where('status_approval', $status)
            )
            ->with('programKerja:id,nama_program_kerja,id_organization')
            ->get();

        $programs = ProgramKerja::query()
            ->where('id_organization', $organizationId)
            ->where('status_approval', $status)
            ->with('tanggalPelaksanaanKegiatan')
            ->get();

        $issues = [
            'global' => [
                'foundation' => [],
                'holiday' => [],
            ],
            'conflicts' => [],
            'renstra' => [],
            'budget' => $plafonCheck,
        ];

        if ($mySchedules->isNotEmpty()) {
            $checker = (new ScheduleConflictChecker())
                ->setActivities($mySchedules)
                ->setOrganizationId($organizationId)
                ->setStatusScopes([$status]);

            $conf = $checker->check();

            $impact = ScheduleConflictImpactMapper::execute(
                foundations: $conf['foundations'] ?? collect(),
                holidays: $conf['holidays'] ?? collect(),
                programs: $programs
            );

            $issues['global']['foundation'] = $impact['foundations'] ?? [];
            $issues['global']['holiday'] = $impact['holidays'] ?? [];

            $issues['conflicts'] = ScheduleConflictPairBuilder::execute($mySchedules);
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
                ->where('status_approval', $status)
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
        $total =
            count($issues['global']['foundation'])
            + count($issues['global']['holiday'])
            + count($issues['conflicts'])
            + count($issues['renstra']);

        return [
            'total' => $total,
            'issues' => $issues,
        ];
    }
}
