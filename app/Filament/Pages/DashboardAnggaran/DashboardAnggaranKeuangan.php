<?php

namespace App\Filament\Pages\DashboardAnggaran;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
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
        return $table
            ->query(
                TanggalPelaksanaanKegiatan::query()
                    ->addSelect([
                        'budget_desain' => \App\Utils\Budget\BudgetPhaseCalculator::getDesignBudgetSubquery(),
                        'budget_perencanaan' => \App\Utils\Budget\BudgetPhaseCalculator::getPlanningBudgetSubquery(),
                    ])
                    ->withSum(['pengajuanPencairanAnggaran as budget_persiapan' => function ($query) {
                        $query->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);
                    }], 'total_pencairan')
            )
            ->columns([
                TextColumn::make('nama_kegiatan')
                    ->label('Nama Program / Event')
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
            ->defaultSort('created_at', 'desc')
            ->striped();
    }
}
