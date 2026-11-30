<?php

namespace App\Filament\Pages\MonitoringKeterlibatan;

use App\Filament\Actions\PageHeaderActionGroup;

use App\Utils\Cache\CacheStd;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;

class DashboardMonitoring extends Page
{
    use HasPageShield;
    use HasFiltersForm {
        mountHasFilters as private mountFilamentFilters;
    }

    protected static ?string $navigationLabel = 'Dashboard Monitoring';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Dashboard Monitoring';

    protected string $view = 'filament.pages.monitoring-keterlibatan.dashboard-monitoring';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PresentationChartLine;

    public function mountHasFilters(): void
    {
        $user = auth()->user();
        $isUnitScoped = $user && !$user->hasRole(['SUPER_ADMIN', 'PLH', 'YAYASAN']) && $user->hasRole(['KEPALA_UNIT', 'UNIT']);

        if ($isUnitScoped && $this->persistsFiltersInSession()) {
            $sessionKey = $this->getFiltersSessionKey();
            if (session()->has($sessionKey)) {
                $savedFilters = (array) session()->get($sessionKey);
                $validOrgIds = array_map('strval', array_keys($this->resolveUnitScopedOrganizations($user)));
                $current = array_values(array_filter(
                    array_map('strval', (array) ($savedFilters['id_organization'] ?? [])),
                    fn (string $id) => in_array($id, $validOrgIds, true)
                ));
                $savedFilters['id_organization'] = $current === [] ? $validOrgIds : $current;
                session()->put($sessionKey, $savedFilters);
            }
        }

        $this->mountFilamentFilters();

        if ($isUnitScoped) {
            $validOrgIds = array_map('strval', array_keys($this->resolveUnitScopedOrganizations($user)));
            $current = array_values(array_filter(
                array_map('strval', (array) ($this->filters['id_organization'] ?? [])),
                fn (string $id) => in_array($id, $validOrgIds, true)
            ));

            if ($current === []) {
                $this->filters['id_organization'] = $validOrgIds;
            } elseif ($current !== ($this->filters['id_organization'] ?? [])) {
                $this->filters['id_organization'] = $current;
            }
        }
    }

    /**
     * Resolve organization options for KEPALA_UNIT / UNIT accounts.
     *
     * @return array<int, string>
     */
    protected function resolveUnitScopedOrganizations(\App\Models\User $user): array
    {
        $simulatedOrgId = session('simulated_org_id');
        $unitOrgIds = $simulatedOrgId ? [(int) $simulatedOrgId] : $user->organizationIds();

        if (empty($unitOrgIds)) {
            return [];
        }

        return CacheStd::remember(
            CacheStd::key('monitoring_org_options', 'unit', $user->id, implode('_', $unitOrgIds)),
            fn() => \App\Models\Organization::whereIn('id', $unitOrgIds)
                ->orderBy('nama_organization')
                ->pluck('nama_organization', 'id')
                ->toArray()
        );
    }

    public function filtersForm(Schema $form): Schema
    {
        $user = auth()->user();
        $currentUserId = $user?->id;
        $currentEmployee = $currentUserId ? \App\Models\Employee::where('user_id', $currentUserId)->first() : null;
        $isGlobalAdmin = $user && $user->hasRole(['SUPER_ADMIN', 'PLH', 'YAYASAN']);
        $isUnitScoped = $user && !$isGlobalAdmin && $user->hasRole(['KEPALA_UNIT', 'UNIT']);

        $orgOptions = [];
        $defaultOrg = [];
        if ($isGlobalAdmin) {
            $orgOptions = CacheStd::remember(
                CacheStd::key('monitoring_org_options', 'admin', auth()->id()),
                fn() => \App\Models\Organization::yangDitampilkan()
                    ->orderBy('nama_organization')
                    ->pluck('nama_organization', 'id')
                    ->toArray()
            );
        } elseif ($isUnitScoped) {
            $orgOptions = $this->resolveUnitScopedOrganizations($user);
            $defaultOrg = array_map('strval', array_keys($orgOptions));
        } elseif ($currentEmployee) {
            $orgOptions = CacheStd::remember(
                CacheStd::key('monitoring_org_options', $currentEmployee->id),
                fn() => \App\Models\Organization::yangDitampilkan()
                    ->whereHas('programKerja.tanggalPelaksanaanKegiatan', function ($q) use ($currentEmployee) {
                        $q->where('id_employee', $currentEmployee->id);
                    })
                    ->pluck('nama_organization', 'id')
                    ->toArray()
            );
        }

        return $form->schema([
            Section::make('Filter Dashboard')
                ->schema([
                    Grid::make(['default' => 2, 'md' => 3, 'xl' => 6])
                        ->schema([
                            Select::make('tahun_pelajaran')
                                ->label('Tahun Pelajaran')
                                ->options(fn () => \App\Models\TahunPelajaran::withoutGlobalScopes()->orderBy('id', 'desc')->pluck('tahun_pelajaran', 'id'))
                                ->default(fn () => (string) \App\Models\TahunPelajaran::currentId())
                                ->selectablePlaceholder(false)
                                ->live(),
                            Select::make('id_organization')
                                ->label('Unit/Divisi')
                                ->options($orgOptions)
                                ->multiple()
                                ->searchable()
                                ->preload()
                                ->placeholder('Semua Unit/Divisi')
                                ->default($defaultOrg)
                                ->disabled($isUnitScoped && count($orgOptions) <= 1)
                                ->live(),
                            Select::make('event_filter')
                                ->label('Tampilan Event')
                                ->options([
                                    'recent_10' => '10 Event Terkini',
                                    'recent_20' => '20 Event Terkini',
                                    'all' => 'Semua Event',
                                    'incomplete' => 'Belum Selesai (< 100%)',
                                    'completed' => 'Selesai (100%)',
                                ])
                                ->default('recent_10')
                                ->selectablePlaceholder(false)
                                ->live(),
                            Select::make('status_selesai')
                                ->label('Status Penyelesaian')
                                ->options([
                                    'all' => 'Semua Status',
                                    'belum_selesai' => 'Belum Selesai (Sembunyikan Selesai)',
                                    'selesai' => 'Selesai (Sudah Submit LPJ)',
                                ])
                                ->default('all')
                                ->selectablePlaceholder(false)
                                ->live(),
                            Select::make('fase_filter')
                                ->label('Fase Event')
                                ->options([
                                    '' => 'Semua Fase',
                                    'Desain' => 'Desain',
                                    'Perencanaan' => 'Perencanaan',
                                    'Persiapan' => 'Persiapan',
                                    'Pelaksanaan' => 'Pelaksanaan',
                                    'Evaluasi' => 'Evaluasi',
                                ])
                                ->default('')
                                ->live(),
                            Select::make('month_filter')
                                ->label('Bulan')
                                ->options(
                                    ['' => 'Semua Bulan'] +
                                        collect(\App\Enums\Bulan::casesTahunAjaran())
                                        ->mapWithKeys(fn($bulan) => [$bulan->value => $bulan->getLabel()])
                                        ->toArray()
                                )
                                ->default('')
                                ->live(),
                        ])
                ])->columnSpanFull()
        ]);
    }

    protected function getFooterWidgets(): array
    {
        return [
            \App\Filament\Widgets\Monitoring\MonitoringStatsOverview::class,
            \App\Filament\Widgets\Monitoring\ProgresEventChartWidget::class,
            \App\Filament\Widgets\Monitoring\SebaranFaseEventChartWidget::class,
            \App\Filament\Widgets\Monitoring\MonitoringEventTableWidget::class,
            \App\Filament\Widgets\Monitoring\KeterlibatanPanitiaTableWidget::class,
            \App\Filament\Widgets\Monitoring\KeterlibatanLinimasaTableWidget::class,
            \App\Filament\Widgets\Monitoring\ProgresIndikatorEventTableWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            PageHeaderActionGroup::make('Ekspor / Cetak', [
                Action::make('cetak_kalender_keterlibatan')
                    ->label('Cetak / Export Kalender Keterlibatan')
                    ->icon(Heroicon::Calendar)
                    ->color('success')
                    ->url(fn() => route('monitoring.cetak-kalender-keterlibatan', [
                        'id_organization' => (array) ($this->filters['id_organization'] ?? []),
                        'month_filter' => $this->filters['month_filter'] ?? '',
                        'event_filter' => $this->filters['event_filter'] ?? 'recent_10',
                        'status_selesai' => $this->filters['status_selesai'] ?? 'all',
                        'fase_filter' => $this->filters['fase_filter'] ?? '',
                    ]))
                    ->openUrlInNewTab(),
                Action::make('export_sebaran_fase')
                    ->label('Export Sebaran Fase Event')
                    ->icon(Heroicon::ArrowDownTray)
                    ->url(fn() => route('export.sebaran-fase-event', [
                        'id_organization' => (array) ($this->filters['id_organization'] ?? []),
                    ]))
                    ->openUrlInNewTab(),
            ]),
        ];
    }
}
