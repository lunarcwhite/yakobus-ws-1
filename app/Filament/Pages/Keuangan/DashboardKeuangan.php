<?php

namespace App\Filament\Pages\Keuangan;

use App\Filament\Pages\EvaluasiKuartal\DashboardEvaluasiKuartal;
use App\Filament\Pages\Event\ApprovalEvent;
use App\Filament\Pages\Event\ApprovalLpj;
use App\Filament\Pages\Event\MonitoringEvent;
use App\Filament\Widgets\Keuangan\FinanceBudgetedEventsWidget;
use App\Filament\Widgets\Keuangan\FinanceDisbursementStatsWidget;
use App\Filament\Widgets\Keuangan\FinanceLpjApprovalWidget;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class DashboardKeuangan extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::ChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Dashboard Finance';

    protected static ?string $title = 'Dashboard Finance';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole('KEUANGAN') ?? false;
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('KEUANGAN') ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('proposals')
                ->label('Proposal')
                ->url(ApprovalEvent::getUrl()),
            Action::make('budgeted_events')
                ->label('Monitoring Event')
                ->url(MonitoringEvent::getUrl()),
            Action::make('lpj_due')
                ->label('Evaluasi LPJ Jatuh Tempo')
                ->url(DashboardEvaluasiKuartal::getUrl()),
            Action::make('lpj_approval')
                ->label('Approval LPJ')
                ->url(ApprovalLpj::getUrl()),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [FinanceDisbursementStatsWidget::class];
    }

    protected function getFooterWidgets(): array
    {
        return [
            FinanceLpjApprovalWidget::class,
            FinanceBudgetedEventsWidget::class,
        ];
    }
}
