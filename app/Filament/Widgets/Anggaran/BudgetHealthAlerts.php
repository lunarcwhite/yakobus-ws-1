<?php

namespace App\Filament\Widgets\Anggaran;

use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Enums\StatusApprovalPencairanAnggaran;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Database\Eloquent\Builder;

class BudgetHealthAlerts extends TableWidget
{
    use InteractsWithPageFilters;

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
    protected static ?string $heading = 'Peringatan Kesehatan Anggaran (Penyerapan Tinggi >= 90%)';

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
                $onlyBudgeted = (bool) ($this->filters['only_budgeted'] ?? true);
                BudgetPhaseCalculator::applyFilters($query, $excludeBos, $excludeInvestasi, $onlyBudgeted, $onlyBos, $onlyInvestasi);

                return $query
                    ->with([
                        'programKerja.organization'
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
                    ], 'total_pencairan')
                    ->addSelect([
                        'budget_perencanaan' => BudgetPhaseCalculator::getPlanningBudgetSubquery($excludeBos, false, $onlyBos),
                        'budget_honor' => BudgetPhaseCalculator::getHonorBudgetSubquery($excludeBos, $onlyBos),
                    ]);
            })
            ->columns([
                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit/Divisi')
                    ->wrap(),
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Program Kerja')
                    ->wrap(),
                TextColumn::make('nama_kegiatan')
                    ->label('Nama Event')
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
                    ->state(function ($record) {
                        $rencana = (float) $record->budget_perencanaan;
                        $realisasi = (float) ($record->budget_pencairan_persiapan ?? 0) + (float) ($record->budget_honor ?? 0);
                        return $rencana > 0 ? round(($realisasi / $rencana) * 100, 1) : 0;
                    })
                    ->badge()
                    ->color(fn($state) => $state >= 100 ? 'danger' : ($state >= 90 ? 'warning' : 'success'))
                    ->formatStateUsing(fn($state) => $state . '%')
                    ->alignCenter(),
            ])
            ->modifyQueryUsing(function (Builder $query) {
                // Filter where absorption is >= 90% and planning budget > 0
                $query->havingRaw('(COALESCE(budget_pencairan_persiapan, 0) + COALESCE(budget_honor, 0)) >= (COALESCE(budget_perencanaan, 0) * 0.9)')
                    ->havingRaw('COALESCE(budget_perencanaan, 0) > 0');
            })
            ->striped()
            ->paginated(false);
    }
}
