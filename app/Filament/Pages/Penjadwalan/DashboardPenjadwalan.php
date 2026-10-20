<?php

namespace App\Filament\Pages\Penjadwalan;

use App\Filament\Widgets\Konflik\ConflictMatrixWidget;
use App\Filament\Widgets\Penjadwalan\JpMingguanTableWidget;
use App\Filament\Widgets\Penjadwalan\JpKelasStatusTableWidget;
use App\Filament\Widgets\Penjadwalan\DistribusiPrioritasWidget;
use App\Filament\Widgets\Penjadwalan\JpModalVsDemandWidget;
use App\Filament\Widgets\Penjadwalan\TrenJpBulananWidget;
use App\Filament\Widgets\Penjadwalan\TopDemandProjectWidget;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DashboardPenjadwalan extends Page
{
    use HasPageShield {
        shouldRegisterNavigation as protected shouldRegisterShieldNavigation;
    }
    use HasFiltersForm;

    protected static ?string $navigationLabel = 'Dashboard penjadwalan';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Dashboard penjadwalan';
    protected string $view = 'filament.pages.penjadwalan.dashboard-penjadwalan';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::CalendarDateRange;

    public static function shouldRegisterNavigation(): bool
    {
        return (auth()->user()?->hasRole([
            'SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN',
            'KEPALA_UNIT', 'UNIT', 'MANAJEMEN', 'PURCHASING', 'PIC_EVENT', 'PIC_LINIMASA',
        ]) ?? false) && static::shouldRegisterShieldNavigation();
    }

    public function filtersForm(Schema $form): Schema
    {
        $user = auth()->user();
        $orgSelect = Select::make('organization_id')
            ->label('Unit/Division')
            ->options(function () use ($user) {
                if ($user->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'PIC', 'PIC_EVENT'])) {
                    return [
                        '' => 'Semua unit/division',
                    ] + \App\Models\Organization::pendidikan()
                        ->orderBy('nama_organization')
                        ->pluck('nama_organization', 'id')
                        ->toArray();
                }

                $orgId = $user->organizationId();
                $org = $user->defaultOrganization();
                return [
                    (string) $orgId => $org?->nama_organization ?? 'Unit/division Saya',
                ];
            })
            ->default(function () use ($user) {
                if ($user->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'PIC', 'PIC_EVENT'])) {
                    return '';
                }
                return (string) ($user->organizationId() ?? '');
            })
            ->selectablePlaceholder(false);

        if (!$user->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'PIC', 'PIC_EVENT'])) {
            $orgSelect->disabled();
        }

        return $form->schema([
            Section::make('Filter Dashboard')
                ->schema([
                    Grid::make(3)
                        ->schema([
                            Select::make('tahun_pelajaran')
                                ->label('Tahun Pelajaran')
                                ->options(fn () => \App\Models\TahunPelajaran::withoutGlobalScopes()->orderBy('id', 'desc')->pluck('tahun_pelajaran', 'id'))
                                ->default(fn () => (string) \App\Models\TahunPelajaran::currentId())
                                ->selectablePlaceholder(false)
                                ->live(),
                            $orgSelect->live(),
                        ])
                ])->columnSpanFull()
        ]);
    }

    protected function getFooterWidgets(): array
    {
        return [
            \App\Filament\Widgets\Penjadwalan\PenjadwalanStatsOverview::class,
            ConflictMatrixWidget::class,
            JpMingguanTableWidget::class,
            JpKelasStatusTableWidget::class,
            DistribusiPrioritasWidget::class,
            JpModalVsDemandWidget::class,
            TrenJpBulananWidget::class,
            TopDemandProjectWidget::class
        ];
    }
}
