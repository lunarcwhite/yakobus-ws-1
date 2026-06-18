<?php

namespace App\Filament\Widgets\Anggaran;

use App\Utils\Budget\BudgetStat;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use App\Utils\Budget\BudgetPhaseCalculator;

class BudgetStatsOverview extends BaseWidget
{
    use InteractsWithPageFilters;

    public function __get($property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters ?? [];
        }

        return parent::__get($property);
    }

    protected function getStats(): array
    {
        $currentFilter = $this->filters['budget_filter'] ?? 'exclude_all';
        $exclusions = BudgetPhaseCalculator::determineExclusions($currentFilter);
        
        session([
            'dashboard_exclude_bos' => $exclusions['exclude_bos'],
            'dashboard_exclude_investasi' => $exclusions['exclude_investasi'],
            'dashboard_only_bos' => $exclusions['only_bos'] ?? false,
            'dashboard_only_investasi' => $exclusions['only_investasi'] ?? false,
        ]);

        $orgId = $this->filters['organization_id'] ?? null;
        $strictPlanning = (bool) ($this->filters['strict_planning'] ?? false);

        $phases = BudgetStat::getBudgetPhasesPerCategory([
            'organization_id' => $orgId,
            'strict_planning' => $strictPlanning,
        ]);

        $totalDesain = (float) $phases->sum('desain');
        $totalRencana = (float) $phases->sum('perencanaan');
        $totalRealisasi = (float) $phases->sum('persiapan');
        $totalPelaporan = (float) $phases->sum('pelaporan');
        
        $totalDicairkan = max(0.0, $totalRealisasi - $totalPelaporan);
        $sisa = max(0.0, $totalRencana - $totalRealisasi);
        $penyerapan = $totalRencana > 0 ? round(($totalRealisasi / $totalRencana) * 100, 1) : 0;

        return [
            Stat::make('Total Pengajuan Awal (Desain)', FormatAngkaJadiMataUang::rupiah($totalDesain))
                ->description('Total anggaran awal yang diajukan')
                ->color('info'),

            Stat::make('Total Rencana Anggaran (Perencanaan)', FormatAngkaJadiMataUang::rupiah($totalRencana))
                ->description('Total alokasi budget dikunci')
                ->color('primary'),

            Stat::make('Total Dana Dicairkan (Persiapan)', FormatAngkaJadiMataUang::rupiah($totalDicairkan))
                ->description('Total pencairan dana disetujui')
                ->color('warning'),

            Stat::make('Total Realisasi Honor (Pelaporan)', FormatAngkaJadiMataUang::rupiah($totalPelaporan))
                ->description('Total pengajuan honor disetujui')
                ->color('success'),

            Stat::make('Sisa Anggaran', FormatAngkaJadiMataUang::rupiah($sisa))
                ->description('Sisa dana perencanaan belum direalisasikan')
                ->color($sisa > 0 ? 'warning' : 'danger'),

            Stat::make('Persentase Penyerapan', $penyerapan . '%')
                ->description('Rasio realisasi berbanding rencana')
                ->color($penyerapan > 90 ? 'success' : ($penyerapan > 50 ? 'warning' : 'primary')),
        ];
    }
}
