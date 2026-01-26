<?php

namespace App\Utils;

use App\Enums\StatusApproval;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TujuanStrategis;

class OrganizationApprovalIssueChecker
{
    public static function execute(int $organizationId, StatusApproval $status): array
    {
        // schedules milik org + status tertentu (untuk range)
        $mySchedules = TanggalPelaksanaanKegiatan::query()
            ->whereHas(
                'programKerja',
                fn($q) => $q
                    ->where('id_organization', $organizationId)
                    ->where('status_approval', $status)
            )
            ->with('programKerja:id,nama_program_kerja,id_organization')
            ->get();

        // ambil semua program yang termasuk status tersebut (untuk mapping dampak holiday/foundation)
        $programs = ProgramKerja::query()
            ->where('id_organization', $organizationId)
            ->where('status_approval', $status)
            ->with('tanggalPelaksanaanKegiatan')
            ->get();

        // default hasil
        $issues = [
            'global' => [
                'foundation' => [],
                'holiday' => [],
            ],
            'conflicts' => [],
            'renstra' => [],
        ];

        // kalau schedule kosong -> global konflik juga kosong
        if ($mySchedules->isNotEmpty()) {
            // Pakai ScheduleConflictChecker untuk dapatkan foundations/holidays (global), plus programs (org scope)
            $checker = (new ScheduleConflictChecker())
                ->setActivities($mySchedules)
                ->setOrganizationId($organizationId)
                ->setStatusScopes([$status]); // ini aman karena status_approval sudah cast, tapi tetap normalize di checker

            $conf = $checker->check();

            // mapping holiday/foundation -> program terdampak
            $impact = ScheduleConflictImpactMapper::execute(
                foundations: $conf['foundations'] ?? collect(),
                holidays: $conf['holidays'] ?? collect(),
                programs: $programs
            );

            $issues['global']['foundation'] = $impact['foundations'] ?? [];
            $issues['global']['holiday'] = $impact['holidays'] ?? [];

            // konflik internal antar proker (pair)
            $issues['conflicts'] = ScheduleConflictPairBuilder::execute($mySchedules);
        }

        // Renstra missing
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
