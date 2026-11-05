<?php

namespace App\Filament\Widgets\Anggaran;

use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Budget\BudgetStat;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Scorecard\BudgetScorecardDetailHelper;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BudgetStatsOverview extends BaseWidget implements HasActions, HasForms
{
    use InteractsWithActions {
        mountAction as private mountBudgetAction;
    }
    use InteractsWithForms;
    use InteractsWithPageFilters;

    protected ?string $pollingInterval = null;

    protected string $view = 'filament.widgets.anggaran.budget-stats-overview';

    public function content(\Filament\Schemas\Schema $schema): \Filament\Schemas\Schema
    {
        // Action resolution discovers schemas, but only a full card render needs stats.
        return $schema->components(fn () => [$this->getSectionContentComponent()]);
    }

    public function mountAction(string $name, array $arguments = [], array $context = []): mixed
    {
        $result = $this->mountBudgetAction($name, $arguments, $context);
        if ($name === 'viewBudgetDetail' && $this->getMountedAction() !== null) {
            // Filament dehydrates the mounted action as an action-modals partial.
            $this->skipRender();
        }

        return $result;
    }

    public function viewBudgetDetailAction(): Action
    {
        return Action::make('viewBudgetDetail')
            ->modalHeading(fn (array $arguments) => $arguments['heading'] ?? 'Rincian Scorecard Budget')
            ->modalWidth('4xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->modalContent(function (array $arguments) {
                $key = $arguments['key'] ?? '';
                $data = BudgetScorecardDetailHelper::getDetailData($key, $this->filters);

                return view('filament.widgets.anggaran.budget-scorecard-detail-modal', [
                    'key' => $key,
                    'data' => $data,
                ]);
            });
    }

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

        $orgId = BudgetPhaseCalculator::resolveOrganizationId($this->filters['organization_id'] ?? null);
        $onlyApprovedPlh = (bool) ($this->filters['only_approved_plh'] ?? true);
        $statusApproval = $onlyApprovedPlh ? \App\Enums\StatusApproval::DIAPPROVE_PLH->value : null;
        $strictPlanning = (bool) ($this->filters['strict_planning'] ?? false);
        $approvedPreparation = (bool) ($this->filters['approved_preparation'] ?? true);
        $approvedReporting = (bool) ($this->filters['approved_reporting'] ?? true);

        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;
        if (blank($tahunPelajaran) || $tahunPelajaran === 'all') {
            $tahunPelajaran = null;
        }

        $phases = BudgetStat::getBudgetPhasesPerCategory([
            'only_budgeted' => (bool) ($this->filters['only_budgeted'] ?? true),
            'selisih_budget' => (bool) ($this->filters['selisih_budget'] ?? false),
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

        // Calculate Cash In & Defisit for filtered events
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
        BudgetPhaseCalculator::applyFilters($eventQuery, $exclusions['exclude_bos'], $exclusions['exclude_investasi'], $onlyBudgeted, $exclusions['only_bos'] ?? false, $exclusions['only_investasi'] ?? false, (bool) ($this->filters['selisih_budget'] ?? false), $strictPlanning);

        $eventIds = $eventQuery->pluck('tanggal_pelaksanaan_kegiatan.id')->toArray();
        $payments = BudgetPhaseCalculator::getRecordedDisbursements($eventQuery, $exclusions['exclude_bos'], $exclusions['only_bos'] ?? false);
        $cashTaken = FormatAngkaJadiMataUang::rupiah($payments['cash_taken']);
        $transferRecorded = FormatAngkaJadiMataUang::rupiah($payments['transfer_recorded']);
        $cashInStats = BudgetPhaseCalculator::getTotalCashInForEvents($eventIds);
        $defisitStats = BudgetPhaseCalculator::getTotalDefisitForEvents($eventIds);

        $totalCashIn = $cashInStats['total'];
        $cashInCashText = FormatAngkaJadiMataUang::rupiah($cashInStats['cash']);
        $cashInTransferText = FormatAngkaJadiMataUang::rupiah($cashInStats['transfer']);

        $totalDefisit = $defisitStats['total'];
        $defisitCashText = FormatAngkaJadiMataUang::rupiah($defisitStats['cash']);
        $defisitTransferText = FormatAngkaJadiMataUang::rupiah($defisitStats['transfer']);

        // Net Disbursed = Preparation Gross - Cash In + Defisit
        $danaKeluarBersih = max(0.0, $totalPersiapan - $totalCashIn + $totalDefisit);
        $sisa = max(0.0, $totalRencana - $danaKeluarBersih);

        return [
            Stat::make('Total Pengajuan Awal (Design)', FormatAngkaJadiMataUang::rupiah($totalDesain))
                ->description('Total budget awal yang diajukan')
                ->color('info')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewBudgetDetail', { key: 'design', heading: 'Rincian Total Pengajuan Awal (Design)' })",
                    'title' => 'Klik untuk melihat rincian pengajuan awal (design) per kategori',
                ]),

            Stat::make('Total Rencana Budget (Planning)', FormatAngkaJadiMataUang::rupiah($totalRencana))
                ->description(($strictPlanning ? 'Planning dari proposal disetujui (Approved Planning aktif)' : 'Planning terkini sesuai filter aktif').' · Event nonaktif tidak dihitung')
                ->color('primary')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewBudgetDetail', { key: 'planning', heading: 'Rincian Total Rencana Budget (Planning)' })",
                    'title' => 'Klik untuk melihat rincian alokasi budget planning dan sisa plafon',
                ]),

            Stat::make('Total Cash Diambil & Pengajuan Non-Cash/Honor (Preparation)', FormatAngkaJadiMataUang::rupiah($totalPersiapan))
                ->description("Cash diambil: {$cashTaken} | Sudah ditransfer: {$transferRecorded} (catatan Finance; non-honor)")
                ->color('warning')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewBudgetDetail', { key: 'preparation', heading: 'Rincian Total Cash Diambil & Pengajuan Non-Cash/Honor (Preparation)' })",
                    'title' => 'Total = Cash diambil + pengajuan non-Cash sesuai filter approval + pengajuan honor selain ditolak Finance. Pembayaran hanya operasional Approved Finance; honor belum membuktikan pembayaran.',
                ]),

            Stat::make('Total Honor dan Realisasi Budget (Reporting)', FormatAngkaJadiMataUang::rupiah($totalPelaporan))
                ->description('Pengajuan honor dan realisasi LPJ sesuai filter aktif')
                ->color('success')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewBudgetDetail', { key: 'reporting', heading: 'Rincian Total Honor & Realisasi Budget (Reporting)' })",
                    'title' => 'Klik untuk melihat sumber Reporting dan rasio nominal Reporting terhadap Preparation',
                ]),

            Stat::make('Total Cash In', FormatAngkaJadiMataUang::rupiah($totalCashIn))
                ->description("Cash: {$cashInCashText} | Transfer: {$cashInTransferText}")
                ->color('success')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewBudgetDetail', { key: 'cash_in', heading: 'Rincian Total Cash In' })",
                    'title' => 'Klik untuk melihat daftar transaksi pengembalian dana (Cash In)',
                ]),

            Stat::make('Total Penggantian Defisit (LPJ)', FormatAngkaJadiMataUang::rupiah($totalDefisit))
                ->description("Cash: {$defisitCashText} | Transfer: {$defisitTransferText}")
                ->color('danger')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewBudgetDetail', { key: 'defisit', heading: 'Rincian Total Penggantian Defisit (LPJ)' })",
                    'title' => 'Klik untuk melihat daftar transaksi penggantian defisit LPJ',
                ]),

            Stat::make('Sisa Budget Tersedia', FormatAngkaJadiMataUang::rupiah($sisa))
                ->description('Planning − (Preparation − Cash In + Defisit LPJ). Preparation setelah penyesuaian dan sisa masing-masing minimal Rp0; bukan saldo kas.')
                ->color($sisa > 0 ? 'warning' : 'danger')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewBudgetDetail', { key: 'sisa', heading: 'Rincian Rekonsiliasi & Sisa Budget Tersedia' })",
                    'title' => 'Klik untuk melihat formula rekonsiliasi dan sisa budget per kategori',
                ]),
        ];
    }
}
