<?php

namespace App\Filament\Pages\AktivitasPengguna;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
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
    use HasPageShield;
    use HasFiltersForm {
        mountHasFilters as private mountFilamentFilters;
    }

    protected static ?string $navigationLabel = 'Dashboard Aktivitas Pengguna';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Dashboard Aktivitas Pengguna';

    protected string $view = 'filament.pages.aktivitas-pengguna.dashboard-aktivitas-pengguna';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Users;

    public function mountHasFilters(): void
    {
        $user = auth()->user();
        $isUnitScoped = $this->isUnitScopedUser($user);

        if ($isUnitScoped && $this->persistsFiltersInSession()) {
            $sessionKey = $this->getFiltersSessionKey();
            if (session()->has($sessionKey)) {
                $savedFilters = (array) session()->get($sessionKey);
                $savedFilters['organization_id'] = $this->normalizeUnitScopedOrgId($user, $savedFilters['organization_id'] ?? null);
                session()->put($sessionKey, $savedFilters);
            }
        }

        $this->mountFilamentFilters();

        if ($isUnitScoped) {
            $this->filters['organization_id'] = $this->normalizeUnitScopedOrgId($user, $this->filters['organization_id'] ?? null);
        }
    }

    protected function isUnitScopedUser(?\App\Models\User $user): bool
    {
        if (!$user) {
            return false;
        }

        return !$user->hasRole(['SUPER_ADMIN', 'PLH', 'YAYASAN']) && $user->hasRole(['KEPALA_UNIT', 'UNIT']);
    }

    /**
     * @return array<int, string>
     */
    protected function resolveUnitScopedOrganizations(\App\Models\User $user): array
    {
        $simulatedOrgId = session('simulated_org_id');
        $unitOrgIds = $simulatedOrgId ? [(int) $simulatedOrgId] : $user->organizationIds();

        if (empty($unitOrgIds)) {
            return [];
        }

        return \App\Models\Organization::whereIn('id', $unitOrgIds)
            ->orderBy('nama_organization')
            ->pluck('nama_organization', 'id')
            ->toArray();
    }

    protected function normalizeUnitScopedOrgId(\App\Models\User $user, mixed $current): string
    {
        $orgOptions = $this->resolveUnitScopedOrganizations($user);
        if (empty($orgOptions)) {
            return '';
        }

        $currentStr = (string) ($current ?? '');
        if ($currentStr !== '' && array_key_exists((int) $currentStr, $orgOptions)) {
            return $currentStr;
        }

        $defaultId = $user->organizationId();
        if ($defaultId && array_key_exists($defaultId, $orgOptions)) {
            return (string) $defaultId;
        }

        return (string) array_key_first($orgOptions);
    }

    public function filtersForm(Schema $form): Schema
    {
        $user = auth()->user();
        $isUnitScoped = $this->isUnitScopedUser($user);

        if ($isUnitScoped) {
            $orgOptions = $this->resolveUnitScopedOrganizations($user);
            $defaultOrg = $this->normalizeUnitScopedOrgId($user, null);
        } else {
            $orgOptions = [
                '' => 'Semua Unit/Organisasi',
            ] + \App\Models\Organization::yangDitampilkan()
                ->orderBy('nama_organization')
                ->pluck('nama_organization', 'id')
                ->toArray();
            $defaultOrg = '';
        }

        return $form->schema([
            Section::make('Filter Dashboard')
                ->schema([
                    Grid::make(3)
                        ->schema([
                            Select::make('organization_id')
                                ->label('Unit/Organisasi')
                                ->options($orgOptions)
                                ->default($defaultOrg)
                                ->selectablePlaceholder(false)
                                ->disabled($isUnitScoped && count($orgOptions) <= 1)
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
