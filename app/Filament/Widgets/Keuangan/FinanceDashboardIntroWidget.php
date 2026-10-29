<?php

namespace App\Filament\Widgets\Keuangan;

use Filament\Widgets\Widget;

class FinanceDashboardIntroWidget extends Widget
{
    protected string $view = 'filament.widgets.keuangan.finance-dashboard-intro';

    protected string|int|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasActiveRole('KEUANGAN') ?? false;
    }
}
