<?php

namespace App\Services\Budget;

use App\Models\Scopes\ActiveTahunPelajaranScope;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetAmount;
use App\Utils\Budget\BudgetPhaseCalculator as Calculator;
use App\Utils\Database\QueryUtils;
use Illuminate\Support\Collection;

/** Request-local batch; IDs must come from the authorized, filtered project query. */
final class RekapBudgetSummary
{
    public function load(array $eventIds, string $phase, bool $excludeBos, bool $onlyBos, bool $strictPlanning, bool $approvedPreparation, bool $approvedReporting): Collection
    {
        if (! in_array($phase, ['design', 'planning', 'preparation', 'reporting', 'realisasi'], true)) {
            throw new \InvalidArgumentException('Fase rekap tidak dikenal.');
        }
        if ($eventIds === []) {
            return collect(); // A valid empty selection has no aggregates to fetch.
        }
        $phase = $phase === 'realisasi' ? 'reporting' : $phase;
        $query = TanggalPelaksanaanKegiatan::withoutGlobalScope(ActiveTahunPelajaranScope::class)->whereKey($eventIds)->select('tanggal_pelaksanaan_kegiatan.id');
        QueryUtils::applyAccessControl($query, 'programKerja');
        $sources = ['spp' => [true, false], 'bos' => [false, true]];
        if (! $excludeBos && ! $onlyBos) {
            $sources['selected'] = [false, false];
        }
        $selected = $onlyBos ? 'bos' : ($excludeBos ? 'spp' : 'selected');
        foreach ($sources as $source => [$exclude, $only]) {
            if ($phase === 'design') {
                $query->selectSub(Calculator::getDesignBudgetSubquery($exclude, $only), 'design_'.$source);
            }
            if ($phase === 'planning' || $source === $selected) {
                $query->selectSub(Calculator::getPlanningBudgetSubquery($exclude, $strictPlanning, $only), 'planning_'.$source);
            }
            if ($phase === 'preparation' || $source === $selected) {
                $query->selectSub(Calculator::getPersiapanBudgetSubquery($exclude, $only, $approvedPreparation, null, true), 'operational_'.$source)
                    ->selectSub(Calculator::getHonorBudgetSubquery($exclude, $only, false, true), 'preparation_honor_'.$source);
            }
            if ($phase === 'reporting') {
                $query->selectSub(Calculator::getRealisasiBudgetSubquery($exclude, $only, $approvedReporting), 'lpj_'.$source)
                    ->selectSub(Calculator::getHonorBudgetSubquery($exclude, $only, $approvedReporting, true), 'reporting_honor_'.$source);
            }
        }
        if ($phase === 'preparation') {
            $query->selectSub(Calculator::getPersiapanBudgetSubquery($excludeBos, $onlyBos, $approvedPreparation, 'cash_taken', true), 'cash');
        }

        // Base rows stay outside Eloquent attributes; no persistent cache, stale snapshots or save pollution.
        return $query->toBase()->get()->mapWithKeys(function ($row) use ($phase, $sources, $selected) {
            $result = [
                'planning' => (float) $row->{'planning_'.$selected},
                'preparation' => BudgetAmount::sum([$row->{'operational_'.$selected}, $row->{'preparation_honor_'.$selected}]),
            ];
            foreach ($sources as $source => $_) {
                $result[$source] = match ($phase) {
                    'design', 'planning' => (float) $row->{$phase.'_'.$source},
                    'preparation' => BudgetAmount::sum([$row->{'operational_'.$source}, $row->{'preparation_honor_'.$source}]),
                    'reporting' => BudgetAmount::sum([$row->{'lpj_'.$source}, $row->{'reporting_honor_'.$source}]),
                };
            }
            $result['selected'] = $result[$selected];
            $result['components'] = match ($phase) {
                'preparation' => ['cash' => (float) $row->cash, 'non_cash' => BudgetAmount::sum([$row->{'operational_'.$selected}, -(float) $row->cash]), 'event_honor' => (float) $row->{'preparation_honor_'.$selected}],
                'reporting' => ['lpj' => (float) $row->{'lpj_'.$selected}, 'event_honor' => (float) $row->{'reporting_honor_'.$selected}],
                default => [],
            };

            return [$row->id => $result];
        });
    }
}
