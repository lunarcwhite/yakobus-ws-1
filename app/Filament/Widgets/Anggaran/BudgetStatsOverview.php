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

    protected ?string $pollingInterval = null;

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

        $orgId = $this->filters['organization_id'] ?? null;
        $onlyApprovedPlh = (bool) ($this->filters['only_approved_plh'] ?? true);
        $statusApproval = $onlyApprovedPlh ? \App\Enums\StatusApproval::DIAPPROVE_PLH->value : null;
        $strictPlanning = (bool) ($this->filters['strict_planning'] ?? false);
        $approvedPreparation = (bool) ($this->filters['approved_preparation'] ?? true);
        $approvedReporting = (bool) ($this->filters['approved_reporting'] ?? true);

        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;

        $phases = BudgetStat::getBudgetPhasesPerCategory([
            'organization_id' => $orgId,
            'tahun_pelajaran' => $tahunPelajaran,
            'status_approval' => $statusApproval,
            'strict_planning' => $strictPlanning,
            'approved_preparation' => $approvedPreparation,
            'approved_reporting' => $approvedReporting,
            'exclude_bos' => $exclusions['exclude_bos'],
            'exclude_investasi' => $exclusions['exclude_investasi'],
            'only_bos' => $exclusions['only_bos'] ?? false,
            'only_investasi' => $exclusions['only_investasi'] ?? false,
        ]);

        $totalDesain = (float) $phases->sum('desain');
        $totalRencana = (float) $phases->sum('perencanaan');
        $totalPersiapan = (float) $phases->sum('persiapan');
        $totalPelaporan = (float) $phases->sum('pelaporan');

        // Calculate CashIn & Defisit for filtered events
        $eventQuery = \App\Models\TanggalPelaksanaanKegiatan::query()
            ->leftJoin('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
            ->whereNull('program_kerja.deleted_at');

        if ($tahunPelajaran) {
            $eventQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->where('program_kerja.id_tahun_pelajaran', $tahunPelajaran);
        }

        if ($orgId) {
            $eventQuery->where('program_kerja.id_organization', $orgId);
        }
        if (filled($statusApproval)) {
            $eventQuery->where('program_kerja.status_approval', $statusApproval);
        }

        \App\Utils\Database\QueryUtils::applyAccessControl($eventQuery, 'programKerja');
        $onlyBudgeted = (bool) ($this->filters['only_budgeted'] ?? true);
        BudgetPhaseCalculator::applyFilters($eventQuery, $exclusions['exclude_bos'], $exclusions['exclude_investasi'], $onlyBudgeted, $exclusions['only_bos'] ?? false, $exclusions['only_investasi'] ?? false);

        $eventIds = $eventQuery->pluck('tanggal_pelaksanaan_kegiatan.id')->toArray();
        $cashInStats = BudgetPhaseCalculator::getTotalCashInForEvents($eventIds);
        $defisitStats = BudgetPhaseCalculator::getTotalDefisitForEvents($eventIds);

        $totalCashIn = $cashInStats['total'];
        $cashInCashText = FormatAngkaJadiMataUang::rupiah($cashInStats['cash']);
        $cashInTransferText = FormatAngkaJadiMataUang::rupiah($cashInStats['transfer']);

        $totalDefisit = $defisitStats['total'];
        $defisitCashText = FormatAngkaJadiMataUang::rupiah($defisitStats['cash']);
        $defisitTransferText = FormatAngkaJadiMataUang::rupiah($defisitStats['transfer']);

        // Net Disbursed = Persiapan Gross - Cash In + Defisit
        $danaKeluarBersih = max(0.0, $totalPersiapan - $totalCashIn + $totalDefisit);
        $sisa = max(0.0, $totalRencana - $danaKeluarBersih);

        $buildUrl = function (?string $phase = null) use ($orgId) {
            $params = [];
            if (filled($phase)) {
                $params['budget_phase'] = $phase;
            }
            if (filled($orgId) && $orgId !== 'all') {
                $params['organization'] = $orgId;
            }
            return route('program-kerja.cetak-rekap', $params);
        };

        return [
            Stat::make('Total Pengajuan Awal (Design)', FormatAngkaJadiMataUang::rupiah($totalDesain))
                ->description('Total budget awal yang diajukan')
                ->color('info')
                ->url($buildUrl('design'), true),

            Stat::make('Total Rencana Budget (Planning)', FormatAngkaJadiMataUang::rupiah($totalRencana))
                ->description('Total alokasi budget dikunci')
                ->color('primary')
                ->url($buildUrl('planning'), true),

            Stat::make('Total Dana Dicairkan (Preparation)', FormatAngkaJadiMataUang::rupiah($totalPersiapan))
                ->description('Total pencairan dana disetujui')
                ->color('warning')
                ->url($buildUrl('preparation'), true),

            Stat::make('Total Honor dan Realisasi Budget (Reporting)', FormatAngkaJadiMataUang::rupiah($totalPelaporan))
                ->description('Total honor dan realisasi budget')
                ->color('success')
                ->url($buildUrl('realisasi'), true),

            Stat::make('Total Pengembalian (CashIn)', FormatAngkaJadiMataUang::rupiah($totalCashIn))
                ->description("Cash: {$cashInCashText} | Transfer: {$cashInTransferText}")
                ->color('success')
                ->url($buildUrl('all'), true),

            Stat::make('Total Penggantian Defisit (LPJ)', FormatAngkaJadiMataUang::rupiah($totalDefisit))
                ->description("Cash: {$defisitCashText} | Transfer: {$defisitTransferText}")
                ->color('danger')
                ->url($buildUrl('all'), true),

            Stat::make('Sisa Budget Tersedia', FormatAngkaJadiMataUang::rupiah($sisa))
                ->description('Sisa alokasi planning setelah Cash In & Defisit')
                ->color($sisa > 0 ? 'warning' : 'danger')
                ->url($buildUrl('all'), true),
        ];
    }
}
