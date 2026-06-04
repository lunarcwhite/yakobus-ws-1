<?php

namespace App\Filament\Widgets\ProgramKerja;

use App\Utils\ProgramKerja\ProgramKerjaStat;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Schemas\Components\Group;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ProgramKerjaStatsOverview extends StatsOverviewWidget
{
    use HasPageShield;

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $user = Auth::user();

        // 1. Query Total
        $totalQuery = ProgramKerjaStat::getProgramKerjaStats();

        // 2. Query Approval (Gunakan logika status yang Anda miliki)
        $approvalParams = [
            'label' => 'Menunggu Approval',
            'url'   => '/admin/approval-program-kerjas',
            'color' => 'danger',
            'icon'  => 'heroicon-m-exclamation-circle',
            'status' => 3
        ];

        if ($user->hasRole('PLH')) {
            $approvalParams['status'] = 4;
            $approvalParams['label']  = 'Menunggu Approval (PLH)';
            $approvalParams['url']    = '/admin/approval-program-kerja-p-l-h-s';
            $approvalParams['icon']   = 'heroicon-m-bell-alert';
        } elseif ($user->hasRole(['SUPER_ADMIN', 'KEUANGAN'])) {
            $approvalParams['status'] = [3, 4];
            $approvalParams['label']  = 'Total Menunggu Approval';
            $approvalParams['color']  = 'warning';
            $approvalParams['icon']   = 'heroicon-m-clipboard-document-check';
        }

        $approvalQuery = ProgramKerjaStat::getProgramKerjaStats(['status_approval' => $approvalParams['status']]);

        // 3. Execution
        $countApproval = $approvalQuery->count();

        // Jika nol, ubah ke sukses
        if ($countApproval === 0) {
            $approvalParams['color'] = 'success';
            $approvalParams['icon']  = 'heroicon-m-check-badge';
        }
        return [
            Group::make([
                Stat::make('Total Project', $totalQuery->count())
                    ->color('primary')
                    ->description('Total project yang terdaftar')
                    ->url('/admin/program-kerjas'),

                Stat::make('Butuh Approval', $countApproval)
                    ->chart(ProgramKerjaStat::getTrendData($approvalQuery))
                    ->color($approvalParams['color'])
                    ->description($approvalParams['label'])
                    ->descriptionIcon($approvalParams['icon'])
                    ->url($approvalParams['url']),
            ])->columns(2)->columnSpanFull(),
        ];
    }

    /**
     * Helper to get counts per day for the last 7 days
     * Returns array like [0, 2, 5, 1, 0, 0, 3]
     */
    private function getTrendData(Builder $query): array
    {
        // 1. Get raw counts grouped by date
        $data = $query
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('DATE(created_at) as date, count(*) as count')
            ->groupBy('date')
            ->pluck('count', 'date')
            ->toArray();

        // 2. Fill in missing days with 0 (so the chart doesn't break)
        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $trend[] = $data[$date] ?? 0;
        }

        return $trend;
    }
}
