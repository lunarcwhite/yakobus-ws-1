<?php

namespace App\Filament\Widgets\Anggaran;

use App\Enums\StatusApprovalPencairanAnggaran;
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

                // Sync with session for widget consumption
                session(['dashboard_exclude_bos' => $excludeBos]);
                session(['dashboard_exclude_investasi' => $excludeInvestasi]);
                session(['dashboard_only_bos' => $onlyBos]);
                session(['dashboard_only_investasi' => $onlyInvestasi]);
                session(['dashboard_filter_organization' => $orgId]);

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
                    ])
                    ->withSum([
                        'pengajuanPencairanAnggaran as budget_pencairan_persiapan' => function ($query) use ($excludeBos, $onlyBos) {
                            $query->where(
                                'status_approval',
                                StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE
                            );
                            if ($onlyBos) {
                                $query->whereHas('rincianItemPencairanAnggaran.anggaranProgramKerja', function ($q) {
                                    $q->whereHas('sumberDana', function ($sq) {
                                        $sq->where('slug', 'bos');
                                    });
                                });
                            } elseif ($excludeBos) {
                                $query->whereHas('rincianItemPencairanAnggaran.anggaranProgramKerja', function ($q) {
                                    $q->whereDoesntHave('sumberDana', function ($sq) {
                                        $sq->where('slug', 'bos');
                                    });
                                });
                            }
                        }
                    ], 'total_pencairan');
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
                    ->label('Selisih Desain vs Perencanaan')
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
            ->striped();
    }
}
