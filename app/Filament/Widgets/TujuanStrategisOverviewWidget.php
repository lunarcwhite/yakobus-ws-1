<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\TujuanStrategis;
use App\Models\ProgramKerja;
use Illuminate\Support\Facades\Auth;
use Filament\Schemas\Components\Group;

class TujuanStrategisOverviewWidget extends BaseWidget
{
    public static function canView(): bool
    {
        return Auth::user()->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEPALA_UNIT', 'UNIT']);
    }

    protected function getStats(): array
    {
        $user = Auth::user();
        $isPlh = $user->hasRole('PLH');
        $isSuperAdmin = $user->hasRole('SUPER_ADMIN');

        // Query untuk ProgramKerja berdasarkan role
        $queryProgramKerja = ProgramKerja::query();
        if (!$isPlh && !$isSuperAdmin) {
            $queryProgramKerja->where('id_organization', $user->id_organization);
        }

        // Query untuk TujuanStrategis
        $queryTujuanStrategis = TujuanStrategis::query()
            ->withCount(['programKerja' => function ($query) use ($user, $isPlh, $isSuperAdmin) {
                if (!$isPlh && !$isSuperAdmin) {
                    $query->where('id_organization', $user->id_organization);
                }
            }]);

        // Ambil data statistik
        $totalProgramKerja = $queryProgramKerja->count();
        $totalTujuanStrategis = $queryTujuanStrategis->count();
        $tujuanStrategisWithPrograms = $queryTujuanStrategis->having('program_kerja_count', '>', 0)->count();

        return [
            Group::make([

                Stat::make('Total strategic objectives', $totalTujuanStrategis)
                    ->description('Seluruh strategic objectives')
                    ->descriptionIcon('heroicon-m-flag')
                    ->color('primary'),

                // Stat::make('Total project', $totalProgramKerja)
                //     ->description('Project aktif')
                //     ->descriptionIcon('heroicon-m-briefcase')
                //     ->color('success'),

                Stat::make('Strategic objectives dengan project', $tujuanStrategisWithPrograms)
                    ->description('Strategic objectives yang memiliki project')
                    ->descriptionIcon('heroicon-m-check-circle')
                    ->color('warning'),
            ])->columns(2)->columnSpanFull(),
        ];
    }
}
