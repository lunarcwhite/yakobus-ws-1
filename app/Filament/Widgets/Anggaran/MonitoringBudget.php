<?php

namespace App\Filament\Widgets\Anggaran;

use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Event\EventBudgetDetailsHelper;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

use Filament\Widgets\Concerns\InteractsWithPageFilters;

class MonitoringBudget extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?string $pollingInterval = null;

    protected string|int|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.custom-table-widget';

    public function getTable(): Table
    {
        if (! isset($this->table)) {
            $this->table = $this->table($this->makeTable());
        }

        return $this->table;
    }

    public function __get($property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters ?? [];
        }

        if ($property === 'table') {
            return $this->getTable();
        }

        return parent::__get($property);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function () {
                $currentFilter = $this->filters['budget_filter'] ?? 'exclude_all';
                $exclusions = BudgetPhaseCalculator::determineExclusions($currentFilter);
                $excludeBos = $exclusions['exclude_bos'];
                $excludeInvestasi = $exclusions['exclude_investasi'];
                $onlyBos = $exclusions['only_bos'] ?? false;
                $onlyInvestasi = $exclusions['only_investasi'] ?? false;
                $orgId = $this->filters['organization_id'] ?? null;
                $onlyApprovedPlh = (bool) ($this->filters['only_approved_plh'] ?? true);
                $statusApproval = $onlyApprovedPlh ? \App\Enums\StatusApproval::DIAPPROVE_PLH->value : null;

                $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;

                $query = TanggalPelaksanaanKegiatan::query()
                    ->leftJoin('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
                    ->whereNull('program_kerja.deleted_at')
                    ->select([
                        'tanggal_pelaksanaan_kegiatan.*',
                        'program_kerja.nama_program_kerja as project_name',
                    ]);

                if ($tahunPelajaran) {
                    $query->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                        ->where('program_kerja.id_tahun_pelajaran', $tahunPelajaran);
                }

                if ($orgId) {
                    $query->where('program_kerja.id_organization', $orgId);
                }
                if (filled($statusApproval)) {
                    $query->where('program_kerja.status_approval', $statusApproval);
                }

                \App\Utils\Database\QueryUtils::applyAccessControl($query, 'programKerja');
                $strictPlanning = (bool) ($this->filters['strict_planning'] ?? false);
                $onlyBudgeted = (bool) ($this->filters['only_budgeted'] ?? true);
                BudgetPhaseCalculator::applyFilters($query, $excludeBos, $excludeInvestasi, $onlyBudgeted, $onlyBos, $onlyInvestasi);

                $selisihBudget = (bool) ($this->filters['selisih_budget'] ?? false);
                if ($selisihBudget) {
                    $designSubquery = BudgetPhaseCalculator::getDesignBudgetSubquery($excludeBos, $onlyBos);
                    $planningSubquery = BudgetPhaseCalculator::getPlanningBudgetSubquery($excludeBos, $strictPlanning, $onlyBos);

                    $query->whereRaw("({$designSubquery->toSql()}) != ({$planningSubquery->toSql()})");
                }

                $faseFilter = $this->filters['fase_berjalan'] ?? null;
                if ($faseFilter) {
                    $matchingIdsQuery = TanggalPelaksanaanKegiatan::query()
                        ->join('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
                        ->whereNull('program_kerja.deleted_at');

                    if ($tahunPelajaran) {
                        $matchingIdsQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                            ->where('program_kerja.id_tahun_pelajaran', $tahunPelajaran);
                    }

                    if ($orgId) {
                        $matchingIdsQuery->where('program_kerja.id_organization', $orgId);
                    }
                    if (filled($statusApproval)) {
                        $matchingIdsQuery->where('program_kerja.status_approval', $statusApproval);
                    }

                    \App\Utils\Database\QueryUtils::applyAccessControl($matchingIdsQuery, 'programKerja');
                    BudgetPhaseCalculator::applyFilters($matchingIdsQuery, $excludeBos, $excludeInvestasi, $onlyBudgeted, $onlyBos, $onlyInvestasi);

                    $matchingIds = $matchingIdsQuery
                        ->select('tanggal_pelaksanaan_kegiatan.*')
                        ->with(['programKerja', 'tanggalFrekuensiPelaksanaanProject.linimasaProgramKerja'])
                        ->get()
                        ->filter(fn($event) => \App\Utils\Event\EventProgressCalculator::getFaseBerjalanForEvent($event) === $faseFilter)
                        ->pluck('id')
                        ->toArray();

                    $query->whereIn('tanggal_pelaksanaan_kegiatan.id', $matchingIds);
                }

                $approvedPreparation = (bool) ($this->filters['approved_preparation'] ?? true);
                $approvedReporting = (bool) ($this->filters['approved_reporting'] ?? true);
                return $query
                    ->with([
                        'programKerja.organization',
                        'approvalProposal',
                        'pengajuanPencairanAnggaran',
                        'tanggalFrekuensiPelaksanaanProject',
                        'linimasaProgramKerja'
                    ])
                    ->addSelect([
                        'budget_desain' => BudgetPhaseCalculator::getDesignBudgetSubquery($excludeBos, $onlyBos),
                        'budget_perencanaan' => BudgetPhaseCalculator::getPlanningBudgetSubquery($excludeBos, $strictPlanning, $onlyBos),
                        'budget_realisasi' => BudgetPhaseCalculator::getRealisasiBudgetSubquery($excludeBos, $onlyBos, $approvedReporting),
                        'budget_honor' => BudgetPhaseCalculator::getHonorBudgetSubquery($excludeBos, $onlyBos, $approvedReporting),
                        'budget_pencairan_persiapan' => BudgetPhaseCalculator::getPersiapanBudgetSubquery($excludeBos, $onlyBos, $approvedPreparation),
                        'budget_cash_in' => BudgetPhaseCalculator::getCashInBudgetSubquery(),
                        'budget_defisit' => BudgetPhaseCalculator::getDefisitBudgetSubquery(),
                    ]);
            })
            ->groups([
                Group::make('project_name')
                    ->label('Project')
                    ->collapsible(),
            ])
            ->defaultGroup('project_name')
            ->columns([
                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit/Divisi')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('nama_kegiatan')
                    ->label('Nama Event')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('tanggal_pelaksanaan')
                    ->label('Tanggal Pelaksanaan')
                    ->getStateUsing(function ($record) {
                        if (!$record->tanggal_mulai_kegiatan) {
                            return '-';
                        }
                        $start = \Carbon\Carbon::parse($record->tanggal_mulai_kegiatan)->translatedFormat('d M Y');
                        $end = $record->tanggal_selesai_kegiatan ? \Carbon\Carbon::parse($record->tanggal_selesai_kegiatan)->translatedFormat('d M Y') : null;
                        return $end ? "{$start} - {$end}" : $start;
                    })
                    ->sortable(query: function ($query, $direction) {
                        return $query->orderBy('tanggal_mulai_kegiatan', $direction);
                    }),
                TextColumn::make('status_event')
                    ->label('Status Event')
                    ->badge()
                    ->getStateUsing(fn($record) => \App\Utils\Event\EventStatusCalculator::calculatePlanningStatus($record->linimasaProgramKerja))
                    ->color(fn(string $state): string => \App\Utils\Event\EventStatusCalculator::getStatusColor($state)),
                TextColumn::make('fase_berjalan')
                    ->label('Fase Berjalan')
                    ->badge()
                    ->getStateUsing(fn($record) => \App\Utils\Event\EventProgressCalculator::getFaseBerjalanForEvent($record))
                    ->color(fn(string $state): string => \App\Utils\Event\EventProgressCalculator::getFaseColor($state)),
                TextColumn::make('status_fase_event')
                    ->label('Status Fase Event')
                    ->badge()
                    ->getStateUsing(fn($record) => \App\Utils\Event\EventPhaseStatusCalculator::getPhaseStatusLabel($record))
                    ->color(fn($record): string => \App\Utils\Event\EventPhaseStatusCalculator::getPhaseStatusColor($record)),
                TextColumn::make('budget_desain')
                    ->label('Design Budget')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable()
                    ->tooltip('Klik untuk melihat rincian budget awal')
                    ->action(EventBudgetDetailsHelper::getDesignBudgetDetailsAction()),
                TextColumn::make('budget_perencanaan')
                    ->label('Planning Budget')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable()
                    ->tooltip('Klik untuk melihat rincian budget')
                    ->action(EventBudgetDetailsHelper::getBudgetDetailsAction()),
                TextColumn::make('budget_persiapan')
                    ->label('Preparation Budget')
                    ->state(fn($record) => (float) ($record->budget_pencairan_persiapan ?? 0) + (float) ($record->budget_honor ?? 0))
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(false)
                    ->tooltip('Klik untuk melihat rincian budget persiapan')
                    ->action(EventBudgetDetailsHelper::getPreparationBudgetDetailsAction()),
                TextColumn::make('budget_pelaporan')
                    ->label('Reporting Budget')
                    ->state(fn($record) => (float) ($record->budget_honor ?? 0) + (float) ($record->budget_realisasi ?? 0))
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(false)
                    ->tooltip('Klik untuk melihat rincian budget pelaporan')
                    ->action(EventBudgetDetailsHelper::getReportingBudgetDetailsAction()),
            ])
            ->filters([])
            ->striped();
    }
}
