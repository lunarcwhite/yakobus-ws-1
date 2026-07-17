<?php

namespace App\Filament\Widgets\Anggaran;

use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Event\EventBudgetDetailsHelper;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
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

    public function mount(): void
    {
        $this->mountInteractsWithTable();

        $this->tableFilters = [
            'selisih_budget' => [
                'isActive' => false,
            ],
        ];
        $this->tableDeferredFilters = [
            'selisih_budget' => [
                'isActive' => false,
            ],
        ];
    }

    public function rendering($view, $data): void
    {
        if (empty($this->tableFilters)) {
            $this->tableFilters = [
                'selisih_budget' => [
                    'isActive' => false,
                ],
            ];
        }
        if (empty($this->tableDeferredFilters)) {
            $this->tableDeferredFilters = [
                'selisih_budget' => [
                    'isActive' => false,
                ],
            ];
        }
    }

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

                $query = TanggalPelaksanaanKegiatan::query()
                    ->leftJoin('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
                    ->whereNull('program_kerja.deleted_at')
                    ->select([
                        'tanggal_pelaksanaan_kegiatan.*',
                        'program_kerja.nama_program_kerja as project_name',
                    ]);

                if ($orgId) {
                    $query->where('program_kerja.id_organization', $orgId);
                }

                \App\Utils\Database\QueryUtils::applyAccessControl($query, 'programKerja');
                $strictPlanning = (bool) ($this->filters['strict_planning'] ?? false);
                $onlyBudgeted = (bool) ($this->filters['only_budgeted'] ?? true);
                BudgetPhaseCalculator::applyFilters($query, $excludeBos, $excludeInvestasi, $onlyBudgeted, $onlyBos, $onlyInvestasi);

                $faseFilter = $this->filters['fase_berjalan'] ?? null;
                if ($faseFilter) {
                    $matchingIdsQuery = TanggalPelaksanaanKegiatan::query()
                        ->join('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
                        ->whereNull('program_kerja.deleted_at');

                    if ($orgId) {
                        $matchingIdsQuery->where('program_kerja.id_organization', $orgId);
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
                        'budget_pelaksanaan' => BudgetPhaseCalculator::getExecutionBudgetSubquery($excludeBos, $onlyBos),
                        'budget_realisasi' => BudgetPhaseCalculator::getRealisasiBudgetSubquery($excludeBos, $onlyBos),
                        'budget_honor' => BudgetPhaseCalculator::getHonorBudgetSubquery($excludeBos, $onlyBos),
                        'budget_pencairan_persiapan' => BudgetPhaseCalculator::getPersiapanBudgetSubquery($excludeBos, $onlyBos),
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
                    ->sortable(false),
                TextColumn::make('budget_pelaksanaan')
                    ->label('Execution Budget')
                    ->state(fn($record) => (float) ($record->budget_pelaksanaan ?? 0))
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('budget_pelaporan')
                    ->label('Reporting Budget')
                    ->state(fn($record) => (float) ($record->budget_honor ?? 0) + (float) ($record->budget_realisasi ?? 0))
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(false),
            ])
            ->filters([
                Filter::make('selisih_budget')
                    ->label('Selisih Design vs Perencanaan')
                    ->query(function ($query) {
                        $currentFilter = $this->filters['budget_filter'] ?? 'exclude_all';
                        $exclusions = BudgetPhaseCalculator::determineExclusions($currentFilter);
                        $excludeBos = $exclusions['exclude_bos'];
                        $onlyBos = $exclusions['only_bos'] ?? false;
                        $strictPlanning = (bool) ($this->filters['strict_planning'] ?? false);

                        $designSubquery = BudgetPhaseCalculator::getDesignBudgetSubquery($excludeBos, $onlyBos);
                        $planningSubquery = BudgetPhaseCalculator::getPlanningBudgetSubquery($excludeBos, $strictPlanning, $onlyBos);

                        return $query->whereRaw("({$designSubquery->toSql()}) != ({$planningSubquery->toSql()})");
                    })
                    ->toggle()
            ])
            ->deferFilters(false)
            ->striped();
    }
}
