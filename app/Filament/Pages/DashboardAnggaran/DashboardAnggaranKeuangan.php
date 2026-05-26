<?php

namespace App\Filament\Pages\DashboardAnggaran;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetPhaseCalculator;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

class DashboardAnggaranKeuangan extends Page implements HasTable
{
    // use HasPageShield;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ChartPie;

    protected static ?string $navigationLabel = 'Dashboard Budget';

    protected static ?string $title = 'Dashboard Budget';

    protected string $view = 'filament.pages.dashboard-anggaran.dashboard-anggaran-keuangan';

    public function table(Table $table): Table
    {
        $query = TanggalPelaksanaanKegiatan::query()
            ->leftJoin('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
            ->select([
                'tanggal_pelaksanaan_kegiatan.*',
                'program_kerja.nama_program_kerja as project_name',
            ]);

        \App\Utils\QueryUtils::applyAccessControl($query, 'programKerja');
        BudgetPhaseCalculator::applyFilters($query, true, true);

        return $table
            ->query(
                $query
                    ->with([
                        'programKerja.organization'
                    ])
                    ->addSelect([
                        'budget_desain' => BudgetPhaseCalculator::getDesignBudgetSubquery(true),
                        'budget_perencanaan' => BudgetPhaseCalculator::getPlanningBudgetSubquery(true),
                    ])
                    ->withSum([
                        'pengajuanPencairanAnggaran as budget_persiapan' => function ($query) {
                            $query->where(
                                'status_approval',
                                StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE
                            )
                            ->whereHas('rincianItemPencairanAnggaran.anggaranProgramKerja', function ($q) {
                                $q->whereDoesntHave('sumberDana', function ($sq) {
                                    $sq->where('slug', 'bos');
                                });
                            });
                        }
                    ], 'total_pencairan')
            )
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
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('id_organization')
                    ->label('Unit')
                    ->relationship('programKerja.organization', 'nama_organization'),
            ])
            ->striped();
    }

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Pages\DashboardAnggaran\Widgets\BudgetPhaseChartWidget::class,
        ];
    }
}
