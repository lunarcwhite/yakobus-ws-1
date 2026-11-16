<?php

namespace App\Filament\Widgets\Anggaran;

use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Event\EventBudgetDetailsHelper;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Illuminate\Support\HtmlString;

class MonitoringBudget extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?string $pollingInterval = null;

    protected string|int|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.custom-table-widget';

    protected array $projectBudgetCache = [];

    private ?\WeakMap $eventPhaseCache = null;

    private ?string $budgetRenderContext = null;

    private function prepareBudgetRenderContext(): void
    {
        $context = serialize([$this->pageFilters, $this->tableFilters, auth()->id(), session('active_role'), session('simulated_role'), session('simulated_org_id'), session('tahun_pelajaran_aktif')]);
        if ($this->budgetRenderContext !== $context) {
            if ($this->budgetRenderContext !== null) {
                $this->projectBudgetCache = [];
            }
            $this->eventPhaseCache = new \WeakMap;
            $this->budgetRenderContext = $context;
        }
    }

    protected function getEventPhase(TanggalPelaksanaanKegiatan $record): string
    {
        $this->prepareBudgetRenderContext();

        return $this->eventPhaseCache[$record] ??= \App\Utils\Event\EventProgressCalculator::getFaseBerjalanForEvent($record);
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

    private function monitoringFilters(): array
    {
        return array_replace($this->pageFilters ?? [], [
            'selisih_budget' => (bool) ($this->getTableFilterState('selisih_budget')['isActive'] ?? false),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('Filter selisih hanya berlaku pada tabel ini dan mengikuti sumber dana serta Approved Planning pada dashboard. Total grup tetap mencakup seluruh event project sesuai filter sumber, termasuk event tanpa selisih.')
            ->query(function () {
                $currentFilter = $this->filters['budget_filter'] ?? 'exclude_all';
                $exclusions = BudgetPhaseCalculator::determineExclusions($currentFilter);
                $excludeBos = $exclusions['exclude_bos'];
                $excludeInvestasi = $exclusions['exclude_investasi'];
                $onlyBos = $exclusions['only_bos'] ?? false;
                $onlyInvestasi = $exclusions['only_investasi'] ?? false;
                $orgId = BudgetPhaseCalculator::resolveOrganizationId($this->filters['organization_id'] ?? null);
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

                $selisihBudget = $this->monitoringFilters()['selisih_budget'];
                if ($selisihBudget) {
                    $designSubquery = BudgetPhaseCalculator::getDesignBudgetSubquery($excludeBos, $onlyBos);
                    $planningSubquery = BudgetPhaseCalculator::getPlanningBudgetSubquery($excludeBos, $strictPlanning, $onlyBos);

                    $query->whereRaw("({$designSubquery->toSql()}) != ({$planningSubquery->toSql()})", [
                        ...$designSubquery->getBindings(), ...$planningSubquery->getBindings(),
                    ]);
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
                        ->filter(fn ($event) => \App\Utils\Event\EventProgressCalculator::getFaseBerjalanForEvent($event) === $faseFilter)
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
                        'linimasaProgramKerja',
                    ])
                    ->addSelect([
                        'budget_desain' => BudgetPhaseCalculator::getDesignBudgetSubquery($excludeBos, $onlyBos),
                        'budget_perencanaan' => BudgetPhaseCalculator::getPlanningBudgetSubquery($excludeBos, $strictPlanning, $onlyBos),
                        'budget_realisasi' => BudgetPhaseCalculator::getRealisasiBudgetSubquery($excludeBos, $onlyBos, $approvedReporting),
                        'budget_honor_preparation' => BudgetPhaseCalculator::getHonorBudgetSubquery($excludeBos, $onlyBos, false),
                        'budget_honor' => BudgetPhaseCalculator::getHonorBudgetSubquery($excludeBos, $onlyBos, $approvedReporting),
                        'budget_pencairan_persiapan' => BudgetPhaseCalculator::getPersiapanBudgetSubquery($excludeBos, $onlyBos, $approvedPreparation),
                        'budget_cash_in' => BudgetPhaseCalculator::getCashInBudgetSubquery(),
                        'budget_defisit' => BudgetPhaseCalculator::getDefisitBudgetSubquery(),
                    ]);
            })
            ->groups([
                Group::make('project_name')
                    ->label('Project')
                    ->collapsible()
                    ->getTitleFromRecordUsing(fn ($record) => $record->project_name ?? $record->programKerja?->nama_program_kerja ?? '-')
                    ->getDescriptionFromRecordUsing(function ($record) {
                        if (! $record || ! $record->id_program_kerja) {
                            return null;
                        }

                        $totals = $this->getProjectBudgetTotals($record->id_program_kerja);
                        $unit = $record->programKerja?->organization?->nama_organization ?? '-';

                        $fmtDesain = \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totals['desain']);
                        $fmtPlanning = \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totals['planning']);
                        $fmtPersiapan = \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totals['persiapan']);
                        $fmtLpj = \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totals['lpj']);
                        $penyerapan = number_format($totals['penyerapan'], 1, ',', '.').'%';

                        $badgeColor = $totals['penyerapan'] > 100
                            ? '#ef4444'
                            : ($totals['penyerapan'] >= 80 ? '#10b981' : '#f59e0b');

                        return new HtmlString("
                            <div style=\"display: inline-flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 4px; font-size: 0.8125rem;\">
                                <span style=\"background: rgba(107, 114, 128, 0.15); padding: 2px 8px; border-radius: 4px; font-weight: 600;\">Unit: {$unit}</span>
                                <span>Design: <strong>{$fmtDesain}</strong></span>
                                <span>&bull;</span>
                                <span>Planning: <strong>{$fmtPlanning}</strong></span>
                                <span>&bull;</span>
                                <span>Preparation: <strong>{$fmtPersiapan}</strong></span>
                                <span>&bull;</span>
                                <span>Reporting: <strong>{$fmtLpj}</strong></span>
                                <span>&bull;</span>
                                <span style=\"display: inline-flex; align-items: center; gap: 4px;\">
                                    Penyerapan: <span style=\"background: {$badgeColor}20; color: {$badgeColor}; font-weight: 700; padding: 1px 7px; border-radius: 9999px; border: 1px solid {$badgeColor}40;\">{$penyerapan}</span>
                                </span>
                            </div>
                        ");
                    }),
            ])
            ->defaultGroup('project_name')
            ->columns([
                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit/ Divisi')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('nama_kegiatan')
                    ->label('Nama Project / Event')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('tanggal_pelaksanaan')
                    ->label('Tanggal Pelaksanaan')
                    ->getStateUsing(function ($record) {
                        if (! $record->tanggal_mulai_kegiatan) {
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
                    ->getStateUsing(fn ($record) => \App\Utils\Event\EventStatusCalculator::calculatePlanningStatus($record->linimasaProgramKerja))
                    ->color(fn (string $state): string => \App\Utils\Event\EventStatusCalculator::getStatusColor($state)),
                TextColumn::make('fase_berjalan')
                    ->label('Fase Berjalan')
                    ->badge()
                    ->getStateUsing(fn ($record) => $this->getEventPhase($record))
                    ->color(fn (string $state): string => \App\Utils\Event\EventProgressCalculator::getFaseColor($state)),
                TextColumn::make('status_fase_event')
                    ->label('Status Fase Event')
                    ->badge()
                    ->getStateUsing(fn ($record) => \App\Utils\Event\EventPhaseStatusCalculator::getPhaseStatusLabel($record, $this->getEventPhase($record)))
                    ->color(fn ($record): string => \App\Utils\Event\EventPhaseStatusCalculator::getPhaseStatusColor($record, $this->getEventPhase($record))),
                TextColumn::make('budget_desain')
                    ->label('Design Budget')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable()
                    ->tooltip('Klik untuk melihat rincian budget awal')
                    ->action(EventBudgetDetailsHelper::getMonitoringDetailsAction('design', fn () => $this->monitoringFilters())),
                TextColumn::make('budget_perencanaan')
                    ->label('Planning Budget')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable()
                    ->tooltip('Klik untuk melihat rincian budget')
                    ->action(EventBudgetDetailsHelper::getMonitoringDetailsAction('planning', fn () => $this->monitoringFilters())),
                TextColumn::make('budget_persiapan')
                    ->label('Preparation Budget')
                    ->state(fn ($record) => (float) ($record->budget_pencairan_persiapan ?? 0) + (float) ($record->budget_honor_preparation ?? 0))
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(false)
                    ->tooltip('Klik untuk melihat rincian budget persiapan')
                    ->action(EventBudgetDetailsHelper::getMonitoringDetailsAction('preparation', fn () => $this->monitoringFilters())),
                ColumnGroup::make('Reporting Budget', [
                    TextColumn::make('budget_pelaporan')
                        ->label('LPJ')
                        ->state(fn ($record) => (float) ($record->budget_honor ?? 0) + (float) ($record->budget_realisasi ?? 0))
                        ->money('IDR', locale: 'id')
                        ->alignEnd()
                        ->sortable(false)
                        ->tooltip('Klik untuk melihat rincian budget pelaporan')
                        ->action(EventBudgetDetailsHelper::getMonitoringDetailsAction('reporting', fn () => $this->monitoringFilters())),
                    TextColumn::make('penyerapan')
                        ->label('Serapan LPJ')
                        ->tooltip('Reporting (realisasi LPJ + pengajuan honor sesuai filter) / Planning × 100%. Di atas 100% berarti nominal Reporting melebihi Planning, bukan persentase jumlah LPJ selesai.')
                        ->state(function ($record) {
                            $planning = (float) ($record->budget_perencanaan ?? 0);
                            $lpj = (float) ($record->budget_honor ?? 0) + (float) ($record->budget_realisasi ?? 0);

                            return $planning > 0 ? round(($lpj / $planning) * 100, 1) : 0.0;
                        })
                        ->badge()
                        ->color(fn ($state) => (float) $state > 100 ? 'danger' : ((float) $state >= 80 ? 'success' : 'warning'))
                        ->formatStateUsing(fn ($state) => number_format((float) $state, 1, ',', '.').'%')
                        ->alignCenter(),
                ]),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['programKerja.organization.nama_organization', 'nama_kegiatan'],
            ))
            ->filters([
                Filter::make('selisih_budget')
                    ->label('Hanya event dengan selisih Design dan Planning')
                    ->toggle(),
            ])
            ->striped();
    }

    protected function getProjectBudgetTotals(?int $programKerjaId): array
    {
        $this->prepareBudgetRenderContext();
        $default = [
            'desain' => 0.0,
            'planning' => 0.0,
            'persiapan' => 0.0,
            'lpj' => 0.0,
            'penyerapan' => 0.0,
        ];

        if (! $programKerjaId) {
            return $default;
        }

        if (isset($this->projectBudgetCache[$programKerjaId])) {
            return $this->projectBudgetCache[$programKerjaId];
        }

        $currentFilter = $this->filters['budget_filter'] ?? 'exclude_all';
        $exclusions = BudgetPhaseCalculator::determineExclusions($currentFilter);
        $excludeBos = $exclusions['exclude_bos'];
        $excludeInvestasi = $exclusions['exclude_investasi'];
        $onlyBos = $exclusions['only_bos'] ?? false;
        $onlyInvestasi = $exclusions['only_investasi'] ?? false;
        $strictPlanning = (bool) ($this->filters['strict_planning'] ?? false);
        $approvedPreparation = (bool) ($this->filters['approved_preparation'] ?? true);
        $approvedReporting = (bool) ($this->filters['approved_reporting'] ?? true);

        $projectIds = $this->getTableRecords()->pluck('id_program_kerja')->push($programKerjaId)->filter()->unique()->all();
        $eventQuery = TanggalPelaksanaanKegiatan::query()
            ->whereIn('id_program_kerja', $projectIds);

        BudgetPhaseCalculator::applyFilters($eventQuery, $excludeBos, $excludeInvestasi, false, $onlyBos, $onlyInvestasi);

        $events = $eventQuery
            ->select(['tanggal_pelaksanaan_kegiatan.id', 'tanggal_pelaksanaan_kegiatan.id_program_kerja'])
            ->addSelect([
                'budget_desain' => BudgetPhaseCalculator::getDesignBudgetSubquery($excludeBos, $onlyBos),
                'budget_perencanaan' => BudgetPhaseCalculator::getPlanningBudgetSubquery($excludeBos, $strictPlanning, $onlyBos),
                'budget_realisasi' => BudgetPhaseCalculator::getRealisasiBudgetSubquery($excludeBos, $onlyBos, $approvedReporting),
                'budget_honor_preparation' => BudgetPhaseCalculator::getHonorBudgetSubquery($excludeBos, $onlyBos, false),
                'budget_honor' => BudgetPhaseCalculator::getHonorBudgetSubquery($excludeBos, $onlyBos, $approvedReporting),
                'budget_pencairan_persiapan' => BudgetPhaseCalculator::getPersiapanBudgetSubquery($excludeBos, $onlyBos, $approvedPreparation),
            ])
            ->get();

        $byProject = $events->groupBy('id_program_kerja');
        foreach ($projectIds as $projectId) {
            $projectEvents = $byProject->get($projectId, collect());
            $desain = (float) $projectEvents->sum('budget_desain');
            $planning = (float) $projectEvents->sum('budget_perencanaan');
            $persiapan = (float) $projectEvents->sum(fn ($e) => (float) ($e->budget_pencairan_persiapan ?? 0) + (float) ($e->budget_honor_preparation ?? 0));
            $lpj = (float) $projectEvents->sum(fn ($e) => (float) ($e->budget_honor ?? 0) + (float) ($e->budget_realisasi ?? 0));
            $this->projectBudgetCache[$projectId] = [
                'desain' => $desain,
                'planning' => $planning,
                'persiapan' => $persiapan,
                'lpj' => $lpj,
                'penyerapan' => $planning > 0 ? round(($lpj / $planning) * 100, 1) : 0.0,
            ];
        }

        return $this->projectBudgetCache[$programKerjaId];
    }
}
