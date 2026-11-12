<?php

namespace App\Filament\Widgets\TujuanStrategis;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\TujuanStrategis;
use App\Models\ProgramKerja;
use App\Utils\Database\QueryUtils;
use App\Utils\ProgramKerja\TujuanStrategis as TujuanStrategisUtil;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Illuminate\Support\Facades\Auth;
use Filament\Schemas\Components\Group;

class TujuanStrategisOverviewWidget extends BaseWidget
{
    use HasPageShield;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return Auth::user()->hasRole(['PLH', 'SUPER_ADMIN', 'KEPALA_UNIT', 'UNIT']);
    }

    protected function getStats(): array
    {
        // 1. Total Objectives (Tetap sama karena ini master data)
        $totalTujuan = TujuanStrategis::count();

        // 2. Objectives yang ada project-nya (Gunakan Utility untuk ACL)
        $tujuanWithPrograms = TujuanStrategisUtil::getCountTujuanWithPrograms();

        return [
            Group::make([

                Stat::make('Total strategic objectives', $totalTujuan)
                    ->description('Seluruh strategic objectives')
                    ->descriptionIcon('heroicon-m-flag')
                    ->color('primary'),

                Stat::make('Strategic objectives dengan project', $tujuanWithPrograms)
                    ->description('Strategic objectives yang memiliki project')
                    ->descriptionIcon('heroicon-m-check-circle')
                    ->color($tujuanWithPrograms > 0 ? 'success' : 'warning'),
            ])->columns(2)->columnSpanFull(),
        ];
    }
}
