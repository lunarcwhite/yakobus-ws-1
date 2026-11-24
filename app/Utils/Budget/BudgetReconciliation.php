<?php

namespace App\Utils\Budget;

use App\Enums\StatusApproval;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

class BudgetReconciliation
{
    public static function dashboardFilters(array $filters): array
    {
        return array_merge(BudgetPhaseCalculator::determineExclusions($filters['budget_filter'] ?? 'exclude_all'), [
            'tahun_pelajaran' => $filters['tahun_pelajaran'] ?? null,
            'organization_id' => BudgetPhaseCalculator::resolveOrganizationId($filters['organization_id'] ?? null),
            'status_approval' => ($filters['only_approved_plh'] ?? true) ? StatusApproval::DIAPPROVE_PLH->value : null,
            'strict_planning' => (bool) ($filters['strict_planning'] ?? false),
            'approved_preparation' => (bool) ($filters['approved_preparation'] ?? true),
            'approved_reporting' => (bool) ($filters['approved_reporting'] ?? true),
            'only_budgeted' => (bool) ($filters['only_budgeted'] ?? true),
            'selisih_budget' => (bool) ($filters['selisih_budget'] ?? false),
        ]);
    }

    public static function summarize(array $filters): array
    {
        return self::fromLines(BudgetStat::getAllocationPhases($filters));
    }

    public static function fromLines(\Illuminate\Support\Collection $phaseLines): array
    {
        $lines = $phaseLines
            ->filter(fn ($line) => $line['desain'] != 0 || $line['perencanaan'] != 0 || ($line['inactive_planning'] ?? 0) != 0);
        $events = DB::table('tanggal_pelaksanaan_kegiatan')->whereIn('id', $lines->pluck('event_id')->unique())
            ->pluck('id_program_kerja', 'id');
        $investments = DB::table('program_kerja_investasis')->whereIn('id_program_kerja', $events->values()->unique())
            ->pluck('id_program_kerja')->flip();
        $bosSources = DB::table('sumber_danas')->where('slug', 'bos')->pluck('id')->flip();
        $matrix = [
            'non_investasi' => ['spp' => 0.0, 'bos' => 0.0],
            'investasi' => ['spp' => 0.0, 'bos' => 0.0],
        ];
        $approvedEvents = DB::query()->fromSub(BudgetPhaseCalculator::approvedPlanningEventIds(), 'approved_events')
            ->whereIn('id_tanggal_pelaksanaan_kegiatan', $lines->pluck('event_id')->unique())
            ->pluck('id_tanggal_pelaksanaan_kegiatan')->flip();
        $result = ['design' => $matrix, 'planning' => $matrix, 'approved_planning' => $matrix];
        $excludedEvents = [];
        foreach ($lines as $line) {
            $projectId = $events->get($line['event_id']);
            if ($projectId === null || !array_key_exists('source_id', $line)) {
                throw new \DomainException('Identitas event dan sumber anggaran wajib tersedia untuk rekonsiliasi.');
            }
            if (($line['inactive_planning'] ?? 0) != 0) {
                $id = $line['event_id'];
                $excludedEvents[$id] ??= ['event_id' => $id, 'name' => $line['inactive_event_name'], 'amount' => 0.0, 'budget_line_ids' => []];
                $excludedEvents[$id]['amount'] += $line['inactive_planning'];
                $excludedEvents[$id]['budget_line_ids'][] = $line['budget_line_id'];
            }
            $category = $investments->has($projectId) ? 'investasi' : 'non_investasi';
            $source = $bosSources->has($line['source_id']) ? 'bos' : 'spp';
            $result['design'][$category][$source] += $line['desain'];
            $result['planning'][$category][$source] += $line['perencanaan'];
            if ($approvedEvents->has($line['event_id'])) {
                $result['approved_planning'][$category][$source] += $line['perencanaan'];
            }
        }
        foreach (['design', 'planning', 'approved_planning'] as $phase) {
            $result[$phase]['total'] = array_sum($result[$phase]['non_investasi']) + array_sum($result[$phase]['investasi']);
            $displayedSum = 0.0;
            foreach (['non_investasi', 'investasi'] as $category) {
                foreach (['spp', 'bos'] as $source) {
                    $displayedSum += round($result[$phase][$category][$source], 2);
                }
            }
            $result[$phase]['display_rounding'] = round(round($result[$phase]['total'], 2) - $displayedSum, 2);
        }
        $result['planning_excluded'] = ['total' => (float) collect($excludedEvents)->sum('amount'), 'event_count' => count($excludedEvents), 'events' => array_values($excludedEvents)];
        return $result;
    }

    public static function tableSummary(Builder $projects): HtmlString
    {
        $ids = (clone $projects)->reorder()->pluck('program_kerja.id')->all();
        $summary = self::summarize(['program_kerja_ids' => $ids, 'exclude_bos' => false, 'exclude_investasi' => false]);
        return new HtmlString(view('filament.widgets.anggaran.budget-reconciliation', [
            'summary' => $summary,
            'scope' => 'Project pada hasil filter/pencarian tabel; tahun dan akses mengikuti sesi aktif. Semua status project yang tampil dihitung.',
        ])->render());
    }
}
