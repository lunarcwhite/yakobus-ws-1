<?php

namespace App\Filament\Widgets\Anggaran;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetPhaseCalculator;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class MonitoringBudget extends TableWidget
{
    protected string|int|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(function () {
                $filters = $this->tableFilters ?? [];

                $excludeBos = ($filters['sumber_danas']['value'] ?? 'non-bos') === 'non-bos';
                $excludeInvestasi = ($filters['investasi']['value'] ?? 'non-investasi') === 'non-investasi';
                $orgId = $filters['id_organization']['value'] ?? null;

                // Sync with session for widget consumption
                session(['dashboard_exclude_bos' => $excludeBos]);
                session(['dashboard_exclude_investasi' => $excludeInvestasi]);
                session(['dashboard_filter_organization' => $orgId]);

                $query = TanggalPelaksanaanKegiatan::query()
                    ->leftJoin('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
                    ->whereNull('program_kerja.deleted_at')
                    ->select([
                        'tanggal_pelaksanaan_kegiatan.*',
                        'program_kerja.nama_program_kerja as project_name',
                    ]);

                \App\Utils\Database\QueryUtils::applyAccessControl($query, 'programKerja');
                BudgetPhaseCalculator::applyFilters($query, $excludeBos, $excludeInvestasi);

                return $query
                    ->with([
                        'programKerja.organization'
                    ])
                    ->addSelect([
                        'budget_desain' => BudgetPhaseCalculator::getDesignBudgetSubquery($excludeBos),
                        'budget_perencanaan' => BudgetPhaseCalculator::getPlanningBudgetSubquery($excludeBos),
                        'budget_honor' => BudgetPhaseCalculator::getHonorBudgetSubquery($excludeBos),
                    ])
                    ->withSum([
                        'pengajuanPencairanAnggaran as budget_pencairan_persiapan' => function ($query) use ($excludeBos) {
                            $query->where(
                                'status_approval',
                                StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE
                            );
                            if ($excludeBos) {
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
                TextColumn::make('budget_desain')
                    ->label('Anggaran Fase Desain')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('budget_perencanaan')
                    ->label('Anggaran Fase Perencanaan')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('budget_persiapan')
                    ->label('Anggaran Fase Persiapan (Diambil)')
                    ->state(fn ($record) => (float) ($record->budget_pencairan_persiapan ?? 0) + (float) ($record->budget_honor ?? 0))
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(false),
                TextColumn::make('budget_pelaporan')
                    ->label('Anggaran Fase Pelaporan')
                    ->state(fn ($record) => (float) ($record->budget_honor ?? 0))
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(false),
            ])
            ->filters([
                SelectFilter::make('id_organization')
                    ->label('Unit')
                    ->relationship('programKerja.organization', 'nama_organization'),
                SelectFilter::make('sumber_danas')
                    ->label('Sumber Dana')
                    ->options([
                        'all' => 'Semua Sumber Dana',
                        'non-bos' => 'Kecualikan BOS',
                    ])
                    ->default('non-bos')
                    ->selectablePlaceholder(false)
                    ->query(fn($query) => $query),
                SelectFilter::make('investasi')
                    ->label('Investasi')
                    ->options([
                        'all' => 'Semua Project',
                        'non-investasi' => 'Kecualikan Investasi',
                    ])
                    ->default('non-investasi')
                    ->selectablePlaceholder(false)
                    ->query(fn($query) => $query),
            ])
            ->striped();
    }
}
