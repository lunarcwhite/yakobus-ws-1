<?php

namespace App\Filament\Pages\Anggaran;

use App\Filament\Widgets\Anggaran\BudgetPhaseChartWidget;
use App\Filament\Widgets\Anggaran\AnggaranPerBulanChart;
use App\Filament\Widgets\Anggaran\AnggaranPerKategoriChart;
use App\Filament\Widgets\Anggaran\MonitoringBudget;
use App\Filament\Widgets\Anggaran\BudgetStatsOverview;
use App\Filament\Widgets\Anggaran\SumberDanaDonutChart;
use App\Enums\StatusApproval;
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
use Filament\Actions\Action;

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
        $isCrossUnit = $user && $user->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN']);

        $orgSelect = Select::make('organization_id')
            ->label('Unit/Division')
            ->options(function () use ($user, $isCrossUnit) {
                if ($isCrossUnit) {
                    return [
                        '' => 'Semua unit/division',
                    ] + \App\Models\Organization::yangDitampilkan()
                        ->orderBy('nama_organization')
                        ->pluck('nama_organization', 'id')
                        ->toArray();
                }

                $simOrgId = session('simulated_org_id');
                $orgId = $simOrgId ? (int) $simOrgId : $user?->organizationId();
                $org = $simOrgId ? \App\Models\Organization::find($simOrgId) : $user?->defaultOrganization();
                return [
                    (string) $orgId => $org?->nama_organization ?? 'Unit/division Saya',
                ];
            })
            ->default(function () use ($user, $isCrossUnit) {
                $simOrgId = session('simulated_org_id');
                if ($simOrgId) {
                    return (string) $simOrgId;
                }
                if ($isCrossUnit) {
                    return '';
                }
                return (string) ($user?->organizationId() ?? '');
            })
            ->selectablePlaceholder(false);

        if (!$isCrossUnit) {
            $orgSelect->disabled();
        }

        return $form->schema([
            Section::make('Filter Dashboard')
                ->schema([
                    Grid::make(4)
                        ->schema([
                            Select::make('tahun_pelajaran')
                                ->label('Tahun Pelajaran')
                                ->options(fn() => \App\Models\TahunPelajaran::withoutGlobalScopes()->orderBy('id', 'desc')->pluck('tahun_pelajaran', 'id'))
                                ->default(fn() => (string) \App\Models\TahunPelajaran::currentId())
                                ->selectablePlaceholder(false)
                                ->live(),
                            Select::make('budget_filter')
                                ->label('Filter Kategori/Tipe Budget')
                                ->options([
                                    'exclude_all' => 'Bukan Dana BOS, Bukan Project Investasi',
                                    'exclude_bos' => 'Kecualikan dana BOS',
                                    'exclude_investasi' => 'Kecualikan Project Investasi',
                                    'show_all' => 'Tampilkan Semua',
                                    'only_bos' => 'BOS / non-investasi',
                                    'only_investasi' => 'Investasi / non-BOS',
                                    'only_bos_investasi' => 'BOS / investasi',
                                ])
                                ->default('exclude_all')
                                ->selectablePlaceholder(false)
                                ->live(),
                            $orgSelect->live(),
                            Toggle::make('only_approved_plh')
                                ->label('Approved Executive Director')
                                ->helperText('Aktifkan untuk hanya menghitung project yang sudah di-approve Executive Director.')
                                ->default(true)
                                ->live(),
                            Toggle::make('strict_planning')
                                ->label('Approved Planning')
                                ->helperText('Aktif: hanya anggaran event dengan proposal disetujui. Nonaktif: seluruh anggaran Planning sesuai filter.')
                                ->default(false)
                                ->live(),
                            Toggle::make('approved_preparation')
                                ->label('Approved Preparation')
                                ->helperText('Aktifkan untuk hanya menghitung pencairan anggaran (Preparation) yang di-approved Finance.')
                                ->default(true)
                                ->live(),
                            Toggle::make('approved_reporting')
                                ->label('Approved Reporting')
                                ->helperText('Aktifkan untuk hanya menghitung honor & realisasi LPJ (reporting) yang di-approved Finance.')
                                ->default(true)
                                ->live(),
                            Toggle::make('only_budgeted')
                                ->label('Hanya Event Berbudget')
                                ->helperText('Aktifkan untuk menyembunyikan event yang tidak memiliki budget.')
                                ->default(true)
                                ->live(),
                            Toggle::make('selisih_budget')
                                ->label('Selisih Design vs Planning')
                                ->helperText('Hanya event dengan selisih budget Design & Planning.')
                                ->default(false)
                                ->live(),
                        ])
                ])->columnSpanFull()
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_missing_sumber_dana')
                ->label('Export Event Tanpa Sumber Dana')
                ->color('warning')
                ->icon('heroicon-o-document-arrow-down')
                ->action(function () {
                    return response()->streamDownload(function () {
                        $events = \App\Models\TanggalPelaksanaanKegiatan::whereHas('anggaranProgramKerja', function ($q) {
                            $q->whereNull('id_sumber_dana');
                        })
                            ->where('is_active', '!=', \App\Enums\StatusActiveEvent::NON_ACTIVE->value)
                            ->with(['programKerja.organization'])->get();

                        $file = fopen('php://output', 'w');
                        // Write CSV Header (Using semicolon separator for better compatibility with Indonesian Excel defaults)
                        fputcsv($file, ['Nama Kegiatan', 'Nama Project', 'Unit/Organization'], ';');

                        foreach ($events as $event) {
                            $namaKegiatan = $event->nama_kegiatan ?? 'Unnamed Event';
                            $namaProker = $event->programKerja->nama_program_kerja ?? 'Unnamed Project';
                            $namaOrg = $event->programKerja->organization->nama_organization ?? 'N/A';
                            fputcsv($file, [$namaKegiatan, $namaProker, $namaOrg], ';');
                        }

                        fclose($file);
                    }, 'event_tanpa_sumber_dana.csv');
                }),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            BudgetStatsOverview::class,
            BudgetPhaseChartWidget::class,
            AnggaranPerBulanChart::class,
            AnggaranPerKategoriChart::class,
            SumberDanaDonutChart::class,
            MonitoringBudget::class,
            \App\Filament\Widgets\Anggaran\InactiveBudgetEvents::class
        ];
    }
}
