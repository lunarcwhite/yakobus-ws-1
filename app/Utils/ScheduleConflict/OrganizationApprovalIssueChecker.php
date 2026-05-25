<?php

namespace App\Utils\ScheduleConflict;

use App\Enums\StatusApproval;
use App\Models\PenjadwalanAktivitas;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TujuanStrategis;
use App\Utils\Budget\UnitBudgetPlafonGuard;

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

        $cacheKey = 'org_issues_' . $organizationId . '_' . ($tahun ?? 'all') . '_' . implode('_', $statusValues);

        return \Illuminate\Support\Facades\Cache::remember($cacheKey, now()->addMinutes(10), function () use ($organizationId, $tahun, $statusValues, $statuses) {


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
        });
    }

    public static function dedupConflicts(array $conflicts): array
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
