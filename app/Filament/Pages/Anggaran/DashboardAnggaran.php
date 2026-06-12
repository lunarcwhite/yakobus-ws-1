<?php

namespace App\Filament\Pages\Anggaran;

use App\Filament\Widgets\Anggaran\BudgetPhaseChartWidget;
use App\Filament\Widgets\Anggaran\AnggaranPerBulanChart;
use App\Filament\Widgets\Anggaran\AnggaranPerKategoriChart;
use App\Filament\Widgets\Anggaran\MonitoringBudget;
use App\Filament\Widgets\Anggaran\BudgetStatsOverview;
use App\Filament\Widgets\Anggaran\SumberDanaDonutChart;
use App\Filament\Widgets\Anggaran\TopProjectsChart;
use App\Filament\Widgets\Anggaran\BudgetHealthAlerts;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DashboardAnggaran extends Page
{
    use HasFiltersForm;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ChartPie;

    protected static ?string $navigationLabel = 'Dashboard Budget';

    protected static ?string $title = 'Dashboard Budget';

    protected string $view = 'filament.pages.anggaran.dashboard-anggaran';

    public function filtersForm(Schema $form): Schema
    {
        $user = auth()->user();
        $orgSelect = Select::make('organization_id')
            ->label('Unit/Division')
            ->options(function () use ($user) {
                if ($user->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'PIC', 'PIC_EVENT'])) {
                    return [
                        '' => 'Semua unit/division',
                    ] + \App\Models\Organization::yangDitampilkan()
                        ->orderBy('nama_organization')
                        ->pluck('nama_organization', 'id')
                        ->toArray();
                }

                $org = \App\Models\Organization::find($user->id_organization);
                return [
                    (string) $user->id_organization => $org?->nama_organization ?? 'Unit/division Saya',
                ];
            })
            ->default(function () use ($user) {
                if ($user->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'PIC', 'PIC_EVENT'])) {
                    return '';
                }
                return (string) $user->id_organization;
            })
            ->selectablePlaceholder(false);

        if (!$user->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'PIC', 'PIC_EVENT'])) {
            $orgSelect->disabled();
        }

        return $form->schema([
            Section::make('Filter Dashboard')
                ->schema([
                    Grid::make(5)
                        ->schema([
                            Select::make('budget_filter')
                                ->label('Filter Budget')
                                ->options([
                                    'exclude_all' => 'Kecualikan BOS & Investasi',
                                    'exclude_bos' => 'Kecualikan BOS',
                                    'exclude_investasi' => 'Kecualikan Investasi',
                                    'show_all' => 'Tampilkan Semua Budget',
                                ])
                                ->default('exclude_all')
                                ->selectablePlaceholder(false),
                            $orgSelect,
                            Select::make('fase_berjalan')
                                ->label('Fase Berjalan')
                                ->options([
                                    '' => 'Semua Fase',
                                    'Desain' => 'Desain',
                                    'Perencanaan' => 'Perencanaan',
                                    'Persiapan' => 'Persiapan',
                                    'Pelaksanaan' => 'Pelaksanaan',
                                    'Evaluasi' => 'Evaluasi',
                                ])
                                ->default(''),
                            Toggle::make('strict_planning')
                                ->label('Strict Planning')
                                ->helperText('Aktifkan untuk hanya menghitung perencanaan jika sudah ada revisi budget.')
                                ->default(false),
                            Toggle::make('only_budgeted')
                                ->label('Hanya Event Beranggaran')
                                ->helperText('Aktifkan untuk menyembunyikan event yang tidak memiliki anggaran.')
                                ->default(true),
                        ])
                ])->columnSpanFull()
        ]);
    }

    protected function getFooterWidgets(): array
    {
        return [
            BudgetStatsOverview::class,
            BudgetPhaseChartWidget::class,
            AnggaranPerBulanChart::class,
            AnggaranPerKategoriChart::class,
            SumberDanaDonutChart::class,
            TopProjectsChart::class,
            BudgetHealthAlerts::class,
            MonitoringBudget::class
        ];
    }
}
