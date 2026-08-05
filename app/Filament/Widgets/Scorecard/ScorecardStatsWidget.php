<?php

namespace App\Filament\Widgets\Scorecard;

use App\Utils\Scorecard\ScorecardCalculator;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Filament\Schemas\Components\Group;

class ScorecardStatsWidget extends BaseWidget
{
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $stats = ScorecardCalculator::getScorecardStats();
        $user = auth()->user();

        $approvedProjects = is_array($stats['total_project']) ? $stats['total_project']['approved'] : $stats['total_project'];
        $totalProjects = is_array($stats['total_project']) ? $stats['total_project']['total'] : $stats['total_project'];

        // Base overview row
        $overviewStats = [
            Stat::make('Total Project', $approvedProjects)
                ->color('primary')
                ->description('Total semua project: ' . $totalProjects)
                ->descriptionIcon('heroicon-m-briefcase'),
        ];

        // Conditional approvals based on role
        if ($user && $user->hasRole(['SUPER_ADMIN', 'PLH'])) {
            $overviewStats[] = Stat::make('Butuh Approval ED', $stats['approval_ed']['count'])
                ->chart($stats['approval_ed']['trend'])
                ->color($stats['approval_ed']['count'] > 0 ? 'danger' : 'success')
                ->description('Project diajukan ke PLH')
                ->descriptionIcon($stats['approval_ed']['count'] > 0 ? 'heroicon-m-exclamation-circle' : 'heroicon-m-check-circle');
        }

        if ($user && $user->hasRole(['SUPER_ADMIN', 'KEPALA_UNIT'])) {
            $overviewStats[] = Stat::make('Butuh Approval KU', $stats['approval_ku']['count'])
                ->chart($stats['approval_ku']['trend'])
                ->color($stats['approval_ku']['count'] > 0 ? 'danger' : 'success')
                ->description('Project diajukan ke Kepala Unit')
                ->descriptionIcon($stats['approval_ku']['count'] > 0 ? 'heroicon-m-exclamation-circle' : 'heroicon-m-check-circle');
        }

        $groups = [
            Group::make($overviewStats)->columns(count($overviewStats))->columnSpanFull(),
            
            Group::make([
                Stat::make('Serapan Budget', $stats['budget_pelaksanaan_pct'] . '%')
                    ->color($stats['budget_pelaksanaan_pct'] < 10 ? 'danger' : ($stats['budget_pelaksanaan_pct'] < 30 ? 'warning' : 'info'))
                    ->description('Pelaksanaan vs Perencanaan')
                    ->descriptionIcon('heroicon-m-chart-bar'),

                Stat::make('Perencanaan Selesai', $stats['perencanaan_selesai_pct'] . '%')
                    ->color($stats['perencanaan_selesai_pct'] < 50 ? 'danger' : ($stats['perencanaan_selesai_pct'] < 80 ? 'warning' : 'success'))
                    ->description('Bulan ' . now()->translatedFormat('F'))
                    ->descriptionIcon('heroicon-m-check-badge'),

                Stat::make('Realisasi Pelaporan', $stats['budget_pelaporan_pct'] . '%')
                    ->color($stats['budget_pelaporan_pct'] < 10 ? 'danger' : ($stats['budget_pelaporan_pct'] < 30 ? 'warning' : 'info'))
                    ->description('Budget pelaporan vs perencanaan bulan ini')
                    ->descriptionIcon('heroicon-m-clipboard-document-list'),

                Stat::make('Capaian Outcome', $stats['capaian_outcome_pct'] . '%')
                    ->color($stats['capaian_outcome_pct'] < 40 ? 'danger' : ($stats['capaian_outcome_pct'] < 70 ? 'warning' : 'success'))
                    ->description('Rerata indikator outcome terisi')
                    ->descriptionIcon('heroicon-m-flag'),
            ])->columns(4)->columnSpanFull(),
        ];

        // Conditional Keuangan approval row
        if ($user && $user->hasRole(['SUPER_ADMIN', 'KEUANGAN'])) {
            $groups[] = Group::make([
                Stat::make('Butuh Approval Keuangan', $stats['approval_keuangan']['count'])
                    ->chart($stats['approval_keuangan']['trend'])
                    ->color($stats['approval_keuangan']['count'] > 0 ? 'danger' : 'success')
                    ->description('Pencairan + Honor')
                    ->descriptionIcon($stats['approval_keuangan']['count'] > 0 ? 'heroicon-m-exclamation-circle' : 'heroicon-m-check-circle'),
            ])->columns(1)->columnSpanFull();
        }

        return $groups;
    }
}
