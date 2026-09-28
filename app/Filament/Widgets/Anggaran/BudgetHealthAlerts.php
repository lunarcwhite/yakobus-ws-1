<?php

namespace App\Filament\Widgets\Anggaran;

use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetPhaseCalculator;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class BudgetHealthAlerts extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?string $pollingInterval = null;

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

    protected string|int|array $columnSpan = 'full';
    protected string $view = 'filament.widgets.custom-table-widget';
    protected static ?string $heading = 'Peringatan Kesehatan Budget (Penyerapan Tinggi >= 90%)';

    public static function canView(): bool
    {
        return false;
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

                $innerQuery = TanggalPelaksanaanKegiatan::query()
                    ->leftJoin('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
                    ->whereNull('program_kerja.deleted_at')
                    ->select([
                        'tanggal_pelaksanaan_kegiatan.*',
                        'program_kerja.nama_program_kerja as project_name',
                    ]);

                if ($tahunPelajaran) {
                    $innerQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                        ->where('program_kerja.id_tahun_pelajaran', $tahunPelajaran);
                }

                if ($orgId) {
                    $innerQuery->where('program_kerja.id_organization', $orgId);
                }
                if (filled($statusApproval)) {
                    $innerQuery->where('program_kerja.status_approval', $statusApproval);
                }

                \App\Utils\Database\QueryUtils::applyAccessControl($innerQuery, 'programKerja');
                $onlyBudgeted = (bool) ($this->filters['only_budgeted'] ?? true);
                BudgetPhaseCalculator::applyFilters($innerQuery, $excludeBos, $excludeInvestasi, $onlyBudgeted, $onlyBos, $onlyInvestasi);

                $strictPlanning = (bool) ($this->filters['strict_planning'] ?? false);
                $approvedPreparation = (bool) ($this->filters['approved_preparation'] ?? true);
                $approvedReporting = (bool) ($this->filters['approved_reporting'] ?? true);
                $innerQuery
                    ->addSelect([
                        'budget_perencanaan' => BudgetPhaseCalculator::getPlanningBudgetSubquery($excludeBos, $strictPlanning, $onlyBos),
                        'budget_honor' => BudgetPhaseCalculator::getHonorBudgetSubquery($excludeBos, $onlyBos, $approvedReporting),
                        'budget_pencairan_persiapan' => BudgetPhaseCalculator::getPersiapanBudgetSubquery($excludeBos, $onlyBos, $approvedPreparation),
                    ])
                    ->havingRaw('(COALESCE(budget_pencairan_persiapan, 0) + COALESCE(budget_honor, 0)) >= (COALESCE(budget_perencanaan, 0) * 0.9)')
                    ->havingRaw('COALESCE(budget_perencanaan, 0) > 0');

                $outerQuery = TanggalPelaksanaanKegiatan::query();
                if ($tahunPelajaran) {
                    $outerQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
                }

                return $outerQuery
                    ->fromSub($innerQuery, 'tanggal_pelaksanaan_kegiatan')
                    ->select('tanggal_pelaksanaan_kegiatan.*')
                    ->selectRaw('
                        CASE WHEN COALESCE(budget_perencanaan, 0) > 0
                        THEN ROUND(((COALESCE(budget_pencairan_persiapan, 0) + COALESCE(budget_honor, 0)) / COALESCE(budget_perencanaan, 0)) * 100, 1)
                        ELSE 0 END as persentase
                    ')
                    ->with([
                        'programKerja.organization'
                    ]);
            })
            ->columns([
                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit/Divisi')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('nama_kegiatan')
                    ->label('Nama Event')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('budget_perencanaan')
                    ->label('Budget Rencana')
                    ->money('IDR', locale: 'id')
                    ->alignEnd(),
                TextColumn::make('budget_pencairan_persiapan')
                    ->label('Realisasi (Persiapan)')
                    ->state(fn($record) => (float) ($record->budget_pencairan_persiapan ?? 0) + (float) ($record->budget_honor ?? 0))
                    ->money('IDR', locale: 'id')
                    ->alignEnd(),
                TextColumn::make('persentase')
                    ->label('Penyerapan (%)')
                    ->sortable()
                    ->badge()
                    ->color(fn($state) => $state >= 100 ? 'danger' : ($state >= 90 ? 'warning' : 'success'))
                    ->formatStateUsing(fn($state) => $state . '%')
                    ->alignCenter(),
            ])
            ->defaultSort('persentase', 'desc')
            ->striped()
            ->paginated([10, 25, 50]);
    }
}
