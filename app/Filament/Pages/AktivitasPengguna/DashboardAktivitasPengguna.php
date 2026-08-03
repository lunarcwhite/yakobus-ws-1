<?php

namespace App\Filament\Pages\AktivitasPengguna;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

class DashboardAktivitasPengguna extends Page
{
    // use HasPageShield;
    use HasFiltersForm;

    protected static ?string $navigationLabel = 'Dashboard Aktivitas Pengguna';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Dashboard Aktivitas Pengguna';

    protected string $view = 'filament.pages.aktivitas-pengguna.dashboard-aktivitas-pengguna';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Users;

    public static function canView(): bool
    {
        return Auth::check() && Auth::user()->hasRole('SUPER_ADMIN');
    }

    public function filtersForm(Schema $form): Schema
    {
        return $form->schema([
            Section::make('Filter Dashboard')
                ->schema([
                    Grid::make(3)
                        ->schema([
                            Select::make('organization_id')
                                ->label('Unit/Organisasi')
                                ->options([
                                    '' => 'Semua Unit/Organisasi',
                                ] + \App\Models\Organization::yangDitampilkan()
                                    ->orderBy('nama_organization')
                                    ->pluck('nama_organization', 'id')
                                    ->toArray())
                                ->default('')
                                ->selectablePlaceholder(false)
                                ->live(),
                            Select::make('role_filter')
                                ->label('Role')
                                ->options([
                                    '' => 'Semua Role',
                                ] + Role::query()
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->toArray())
                                ->default('')
                                ->selectablePlaceholder(false)
                                ->live(),
                            Select::make('time_range')
                                ->label('Rentang Aktivitas')
                                ->options([
                                    'today' => 'Hari Ini',
                                    'week' => '7 Hari Terakhir',
                                    'month' => '30 Hari Terakhir',
                                    'all' => 'Semua Waktu',
                                ])
                                ->default('today')
                                ->selectablePlaceholder(false)
                                ->live(),
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }

    protected function getFooterWidgets(): array
    {
        return [
            \App\Filament\Widgets\AktivitasPengguna\StatsOverviewAktivitasPengguna::class,
            \App\Filament\Widgets\AktivitasPengguna\DistribusiRoleChartWidget::class,
            \App\Filament\Widgets\AktivitasPengguna\TrenSesiChartWidget::class,
            \App\Filament\Widgets\AktivitasPengguna\OnlineUsersTableWidget::class,
            \App\Filament\Widgets\AktivitasPengguna\AktivitasTerbaruTableWidget::class,
            \App\Filament\Widgets\AktivitasPengguna\RiwayatLoginTableWidget::class,
        ];
    }
}
