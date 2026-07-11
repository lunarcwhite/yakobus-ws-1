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
            'exclude_bos' => $exclusions['exclude_bos'],
            'exclude_investasi' => $exclusions['exclude_investasi'],
            'only_bos' => $exclusions['only_bos'] ?? false,
            'only_investasi' => $exclusions['only_investasi'] ?? false,
        ]);

        $totalDesain = (float) $phases->sum('desain');
        $totalRencana = (float) $phases->sum('perencanaan');
        $totalRealisasi = (float) $phases->sum('persiapan');
        $totalPelaksanaan = (float) $phases->sum('pelaksanaan');
        $totalPelaporan = (float) $phases->sum('pelaporan');

        $totalDicairkan = max(0.0, $totalRealisasi - $totalPelaporan);
        $sisa = max(0.0, $totalRencana - $totalRealisasi);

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

            Stat::make('Total Penggunaan Anggaran (Pelaksanaan)', FormatAngkaJadiMataUang::rupiah($totalPelaksanaan))
                ->description('Total penggunaan anggaran')
                ->color('info'),

            Stat::make('Total Honor dan Realisasi Anggaran (Pelaporan)', FormatAngkaJadiMataUang::rupiah($totalPelaporan))
                ->description('Total honor dan realisasi anggaran')
                ->color('success'),

            Stat::make('Sisa Anggaran', FormatAngkaJadiMataUang::rupiah($sisa))
                ->description('Sisa dana perencanaan belum direalisasikan')
                ->color($sisa > 0 ? 'warning' : 'danger'),
        ];
    }
}
