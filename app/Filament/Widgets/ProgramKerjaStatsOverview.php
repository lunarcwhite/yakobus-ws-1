<?php

namespace App\Filament\Widgets;

use App\Models\ProgramKerja;
use Filament\Schemas\Components\Group;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ProgramKerjaStatsOverview extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $user = Auth::user();
        $isPlh = $user->hasRole('PLH');
        $isSuperAdmin = $user->hasRole('SUPER_ADMIN');

        $queryTotal = ProgramKerja::query();
        if (! $isPlh && ! $isSuperAdmin) {
            // Regular User: Limit to their Org
            $queryTotal->where('id_organization', $user->id_organization);
        }

        // B. Query for "Butuh Approval"
        $queryApproval = ProgramKerja::query();
        $approvalLabel = 'Menunggu Approval';
        $approvalUrl = '/admin/approval-program-kerjas';
        $approvalColor = 'success';
        $approvalIcon = 'heroicon-m-check-circle';

        if ($isPlh) {
            // PLH: Check Status 4 (Global)
            $queryApproval->where('status_approval', 4);
            $approvalLabel = 'Menunggu Approval (PLH)';
            $approvalUrl = '/admin/approval-program-kerja-p-l-h-s';
            $approvalColor = 'danger'; // Default to danger for PLH
            $approvalIcon = 'heroicon-m-bell-alert';

        } elseif ($isSuperAdmin) {
            // Superadmin: Check Status 3 & 4
            $queryApproval->whereIn('status_approval', [3, 4]);
            $approvalLabel = 'Total Menunggu Approval';
            $approvalColor = 'warning';
            $approvalIcon = 'heroicon-m-clipboard-document-check';

        } else {
            // Regular User: Check Status 3 (Own Org)
            $queryApproval->where('id_organization', $user->id_organization)
                ->where('status_approval', 3);
            $approvalLabel = 'Menunggu Approval Kepala Unit';
            $approvalColor = 'danger';
            $approvalIcon = 'heroicon-m-exclamation-circle';
        }

        // Get Counts
        $countTotal = $queryTotal->count();
        $countApproval = $queryApproval->count();

        // Get Trends (Sparklines) - Last 7 Days
        $trendTotal = $this->getTrendData(clone $queryTotal);
        $trendApproval = $this->getTrendData(clone $queryApproval);

        // Adjust Approval Color based on count
        if ($countApproval === 0) {
            $approvalColor = 'success';
            $approvalIcon = 'heroicon-m-check-badge';
        }

        // --- 3. RETURN STATS ---

        return [
            Group::make([

                Stat::make('Total Program Kerja', $countTotal)
                    ->description('7 hari terakhir')
                    ->descriptionIcon('heroicon-m-arrow-trending-up')
                    ->chart($trendTotal) // REAL DATA
                    ->color('primary')
                    ->url('/admin/approval-program-kerjas'),

                Stat::make('Butuh Approval', $countApproval)
                    ->description($approvalLabel)
                    ->descriptionIcon($approvalIcon)
                    ->chart($trendApproval) // REAL DATA
                    ->color($approvalColor)
                    ->url($approvalUrl),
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
