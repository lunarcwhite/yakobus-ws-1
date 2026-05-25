<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\Konflik\ConflictMatrixWidget;
use App\Filament\Widgets\Penjadwalan\DistribusiPrioritasWidget;
use App\Filament\Widgets\Penjadwalan\JpDemand;
use App\Filament\Widgets\Penjadwalan\JpKelasStatusTableWidget;
use App\Filament\Widgets\Penjadwalan\JpMingguanTableWidget;
use App\Filament\Widgets\Penjadwalan\JpModalVsDemandWidget;
use App\Filament\Widgets\Penjadwalan\JpPembelajaranWidget;
use App\Filament\Widgets\Penjadwalan\JpSupplyWidget;
use App\Filament\Widgets\Penjadwalan\JpSurplusDefisitWidget;
use App\Filament\Widgets\Penjadwalan\ModalWaktuOverview;
use App\Filament\Widgets\Penjadwalan\TopDemandProjectWidget;
use App\Filament\Widgets\Penjadwalan\TrenJpBulananWidget;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class DashboardPenjadwalan extends Page
{
    use HasPageShield;

    protected static ?string $navigationLabel = 'Dashboard penjadwalan';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Dashboard penjadwalan';
    protected string $view = 'filament.pages.dashboard-penjadwalan';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::CalendarDateRange;

    protected function getHeaderWidgets(): array
    {
        return [
            ConflictMatrixWidget::class,
            JpMingguanTableWidget::class,
            JpKelasStatusTableWidget::class,
            // ModalWaktuOverview::class,
            // JpSupplyWidget::class,
            // JpPembelajaranWidget::class,
            // JpDemand::class,
            // JpSurplusDefisitWidget::class,
            DistribusiPrioritasWidget::class,
            JpModalVsDemandWidget::class,
            TopDemandProjectWidget::class
            // TrenJpBulananWidget::class,
        ];
    }
}
