<?php

namespace App\Filament\Pages\EvaluasiKuartal;

use App\Models\Organization;
use App\Models\TahunPelajaran;
use App\Utils\Evaluasi\EvaluasiKuartalHelper;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use UnitEnum;

class DashboardEvaluasiKuartal extends Page
{
    use HasFiltersForm {
        mountHasFilters as private mountFilamentFilters;
    }

    public function mountHasFilters(): void
    {
        $savedFilters = $this->filters;
        if (empty($savedFilters) && $this->persistsFiltersInSession()) {
            $savedFilters = session()->get($this->getFiltersSessionKey());
        }

        // Older sessions may have stored false when the new toggle was first hydrated.
        $migrationKey = $this->getFiltersSessionKey() . '_budgeted_default_v1';
        if (! session()->has($migrationKey)) {
            $savedFilters = $savedFilters ?? [];
            $savedFilters['budgeted_only'] = true;
            $this->filters = $savedFilters;
            session()->put($migrationKey, true);
        } elseif (is_array($savedFilters) && ! array_key_exists('budgeted_only', $savedFilters)) {
            $savedFilters['budgeted_only'] = true;
            $this->filters = $savedFilters;
        }

        $this->mountFilamentFilters();
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PresentationChartBar;

    protected static ?string $navigationLabel = 'Dashboard Evaluasi Kuartal';

    protected static ?string $title = 'Dashboard Evaluasi Kuartal';

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament.pages.evaluasi-kuartal.dashboard-evaluasi-kuartal';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }

        return $user->hasAnyRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'KEPALA_UNIT', 'MANAJEMEN', 'UNIT', 'PIC']);
    }

    public function filtersForm(Schema $form): Schema
    {
        $user = auth()->user();
        $isGlobalAdmin = EvaluasiKuartalHelper::isGlobalExecutiveUser($user);
        $allowedOrgIds = EvaluasiKuartalHelper::resolveAllowedOrgIds($user);

        if ($isGlobalAdmin) {
            $orgOptions = Organization::yangDitampilkan()
                ->orderBy('nama_organization')
                ->pluck('nama_organization', 'id')
                ->toArray();
            $defaultOrg = [];
        } else {
            // Non-admin (contoh: Kepala Unit SMA / PIC SMA) HANYA melihat unit miliknya
            $orgOptions = Organization::whereIn('id', $allowedOrgIds ?? [])
                ->orderBy('nama_organization')
                ->pluck('nama_organization', 'id')
                ->toArray();
            $defaultOrg = !empty($allowedOrgIds) ? array_map('strval', $allowedOrgIds) : [];
        }

        return $form->schema([
            Section::make('Filter Evaluasi')
                ->description('Sesuaikan periode, unit, dan cakupan event pada laporan.')
                ->collapsible()
                ->columnSpanFull()
                ->schema([
                    Grid::make(['default' => 1, 'sm' => 2, 'md' => 3])
                        ->schema([
                            Select::make('quartal')
                                ->label('Periode Kuartal')
                                ->options([
                                    'Q1' => 'Kuartal 1 (Jul - Sep 2026)',
                                    'Q2' => 'Kuartal 2 (Okt - Des 2026)',
                                    'Q3' => 'Kuartal 3 (Jan - Mar 2027)',
                                    'Q4' => 'Kuartal 4 (Apr - Jun 2027)',
                                    'ALL' => 'Semua Kuartal (1 Tahun Penuh)',
                                ])
                                ->default('Q1')
                                ->selectablePlaceholder(false)
                                ->live(),

                            Select::make('id_organization')
                                ->label('Unit / Divisi')
                                ->multiple()
                                ->options($orgOptions)
                                ->placeholder('Semua Unit/Divisi')
                                ->default($defaultOrg)
                                ->disabled(!$isGlobalAdmin && count($allowedOrgIds ?? []) <= 1)
                                ->live(),

                            Select::make('tahun_pelajaran')
                                ->label('Tahun Pelajaran')
                                ->options(fn() => TahunPelajaran::withoutGlobalScopes()->orderBy('id', 'desc')->pluck('tahun_pelajaran', 'id'))
                                ->default(fn() => (string) TahunPelajaran::currentId())
                                ->selectablePlaceholder(false)
                                ->live(),
                        ]),
                    Section::make('Cakupan event')
                        ->description('Berlaku untuk ringkasan, rincian, dan ekspor Excel.')
                        ->extraAttributes(['class' => 'evaluasi-budget-filter'])
                        ->schema([
                            Toggle::make('budgeted_only')
                                ->label('Hanya event beranggaran')
                                ->helperText('Matikan untuk menyertakan event tanpa anggaran.')
                                ->default(true)
                                ->live(),
                        ]),
                ]),
        ]);
    }

    public function getSummaryDataProperty(): array
    {
        $quartal = $this->filters['quartal'] ?? 'Q1';
        $orgIds = !empty($this->filters['id_organization']) ? (array) $this->filters['id_organization'] : null;
        $tpId = !empty($this->filters['tahun_pelajaran']) ? (int) $this->filters['tahun_pelajaran'] : null;

        return EvaluasiKuartalHelper::getSummaryMetrics($quartal, $orgIds, $tpId, auth()->user(), (bool) ($this->filters['budgeted_only'] ?? true));
    }

    public function getRekapPerUnitProperty(): array
    {
        $quartal = $this->filters['quartal'] ?? 'Q1';
        $orgIds = !empty($this->filters['id_organization']) ? (array) $this->filters['id_organization'] : null;
        $tpId = !empty($this->filters['tahun_pelajaran']) ? (int) $this->filters['tahun_pelajaran'] : null;

        return EvaluasiKuartalHelper::getRekapPerUnit($quartal, $tpId, $orgIds, auth()->user(), (bool) ($this->filters['budgeted_only'] ?? true));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_excel')
                ->label('Export Rapor Kuartal (.xlsx)')
                ->icon(Heroicon::ArrowDownTray)
                ->color('success')
                ->action(function () {
                    $quartal = $this->filters['quartal'] ?? 'Q1';
                    $orgIds = !empty($this->filters['id_organization']) ? (array) $this->filters['id_organization'] : null;
                    $tpId = !empty($this->filters['tahun_pelajaran']) ? (int) $this->filters['tahun_pelajaran'] : null;

                    try {
                        $filePath = EvaluasiKuartalHelper::generateExcelFile($quartal, $orgIds, $tpId, auth()->user(), (bool) ($this->filters['budgeted_only'] ?? true));
                        Notification::make()
                            ->title('Export Berhasil')
                            ->body("File laporan evaluasi kuartal {$quartal} berhasil dibuat.")
                            ->success()
                            ->send();

                        return response()->download($filePath)->deleteFileAfterSend(true);
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Gagal Export')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    public function viewDetailAction(): Action
    {
        return Action::make('viewDetail')
            ->modalHeading(fn(array $arguments) => $arguments['heading'] ?? 'Rincian Evaluasi Kuartal')
            ->modalDescription(fn(array $arguments) => $arguments['subheading'] ?? 'Audit data dan transparansi sumber evaluasi.')
            ->modalWidth('5xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->modalContent(function (array $arguments) {
                $key = $arguments['key'] ?? 'proposal';
                $filterType = $arguments['filter_type'] ?? 'all';
                $quartal = $this->filters['quartal'] ?? 'Q1';
                $orgIds = !empty($this->filters['id_organization']) ? (array) $this->filters['id_organization'] : null;
                $tpId = !empty($this->filters['tahun_pelajaran']) ? (int) $this->filters['tahun_pelajaran'] : null;

                $data = EvaluasiKuartalHelper::getDrillDownData($key, $filterType, $quartal, $orgIds, $tpId, auth()->user(), (bool) ($this->filters['budgeted_only'] ?? true));

                return view('filament.pages.evaluasi-kuartal.detail-modal', [
                    'key' => $key,
                    'filterType' => $filterType,
                    'data' => $data,
                ]);
            });
    }
}
