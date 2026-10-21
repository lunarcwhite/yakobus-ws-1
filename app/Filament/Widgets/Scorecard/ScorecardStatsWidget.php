<?php

namespace App\Filament\Widgets\Scorecard;

use App\Utils\Scorecard\ScorecardCalculator;
use App\Utils\Scorecard\ScorecardDetailHelper;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Filament\Schemas\Components\Group;

class ScorecardStatsWidget extends BaseWidget implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    protected ?string $pollingInterval = null;

    protected string $view = 'filament.widgets.scorecard.scorecard-stats-widget';

    public function viewScorecardDetailAction(): Action
    {
        return Action::make('viewScorecardDetail')
            ->modalHeading(fn(array $arguments) => $arguments['heading'] ?? 'Rincian Scorecard')
            ->modalWidth('4xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->modalContent(function (array $arguments) {
                $key = $arguments['key'] ?? '';
                $data = ScorecardDetailHelper::getDetailData($key);
                return view('filament.widgets.scorecard.scorecard-detail-modal', [
                    'key' => $key,
                    'data' => $data,
                ]);
            });
    }

    protected function getStats(): array
    {
        $stats = ScorecardCalculator::getScorecardStats();
        $user = auth()->user();

        $approvedProjects = is_array($stats['total_project']) ? $stats['total_project']['approved'] : $stats['total_project'];
        $totalProjects = is_array($stats['total_project']) ? $stats['total_project']['total'] : $stats['total_project'];

        // Base overview row
        $overviewStats = [
            Stat::make('Total Project Approved', $approvedProjects)
                ->color('primary')
                ->description('Total semua project: ' . $totalProjects)
                ->descriptionIcon('heroicon-m-briefcase')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewScorecardDetail', { key: 'total_project', heading: 'Rincian Total Project' })",
                    'title' => 'Klik untuk melihat rincian status & sebaran project',
                ]),
        ];

        // Conditional approvals based on role
        if ($user && $user->hasRole(['SUPER_ADMIN', 'PLH'])) {
            $overviewStats[] = Stat::make('Butuh Approval ED', $stats['approval_ed']['count'])
                ->chart($stats['approval_ed']['trend'])
                ->color($stats['approval_ed']['count'] > 0 ? 'danger' : 'success')
                ->description('Project diajukan ke PLH')
                ->descriptionIcon($stats['approval_ed']['count'] > 0 ? 'heroicon-m-exclamation-circle' : 'heroicon-m-check-circle')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewScorecardDetail', { key: 'approval_ed', heading: 'Antrean Approval Executive Director' })",
                    'title' => 'Klik untuk melihat antrean project menunggu approval PLH',
                ]);
        }

        if ($user && $user->hasRole(['SUPER_ADMIN', 'KEPALA_UNIT'])) {
            $overviewStats[] = Stat::make('Butuh Approval KU', $stats['approval_ku']['count'])
                ->chart($stats['approval_ku']['trend'])
                ->color($stats['approval_ku']['count'] > 0 ? 'danger' : 'success')
                ->description('Project diajukan ke Kepala Unit')
                ->descriptionIcon($stats['approval_ku']['count'] > 0 ? 'heroicon-m-exclamation-circle' : 'heroicon-m-check-circle')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewScorecardDetail', { key: 'approval_ku', heading: 'Antrean Approval Kepala Unit' })",
                    'title' => 'Klik untuk melihat antrean project menunggu approval Kepala Unit',
                ]);
        }

        $groups = [
            Group::make($overviewStats)->columns(count($overviewStats))->columnSpanFull(),

            Group::make([
                Stat::make('Serapan Pencairan', $stats['budget_pelaksanaan_pct'] . '%')
                    ->color($stats['budget_pelaksanaan_pct'] < 10 ? 'danger' : ($stats['budget_pelaksanaan_pct'] < 30 ? 'warning' : 'info'))
                    ->description('Pencairan (Persiapan) vs Perencanaan')
                    ->descriptionIcon('heroicon-m-banknotes')
                    ->extraAttributes([
                        'x-on:click' => "\$wire.mountAction('viewScorecardDetail', { key: 'budget_pelaksanaan', heading: 'Rincian Serapan Pencairan' })",
                        'title' => 'Klik untuk melihat rincian serapan pencairan anggaran per kategori',
                    ]),

                Stat::make('Perencanaan Selesai', $stats['perencanaan_selesai_pct'] . '%')
                    ->color($stats['perencanaan_selesai_pct'] < 50 ? 'danger' : ($stats['perencanaan_selesai_pct'] < 80 ? 'warning' : 'success'))
                    ->description('Bulan ' . now()->translatedFormat('F'))
                    ->descriptionIcon('heroicon-m-check-badge')
                    ->extraAttributes([
                        'x-on:click' => "\$wire.mountAction('viewScorecardDetail', { key: 'perencanaan_selesai', heading: 'Rincian Perencanaan Selesai Bulan Ini' })",
                        'title' => 'Klik untuk melihat status perencanaan event bulan berjalan',
                    ]),

                Stat::make('Realisasi Pelaporan', $stats['budget_pelaporan_pct'] . '%')
                    ->color($stats['budget_pelaporan_pct'] < 10 ? 'danger' : ($stats['budget_pelaporan_pct'] < 30 ? 'warning' : 'success'))
                    ->description(($stats['lpj_compliance_pct'] ?? 0) . '% LPJ dari dana cair')
                    ->descriptionIcon('heroicon-m-clipboard-document-check')
                    ->extraAttributes([
                        'x-on:click' => "\$wire.mountAction('viewScorecardDetail', { key: 'budget_pelaporan', heading: 'Rincian Realisasi Pelaporan LPJ' })",
                        'title' => 'Klik untuk melihat perbandingan realisasi LPJ per bulan dan kepatuhan pencairan',
                    ]),

                Stat::make('Capaian Outcome', $stats['capaian_outcome_pct'] . '%')
                    ->color($stats['capaian_outcome_pct'] < 40 ? 'danger' : ($stats['capaian_outcome_pct'] < 70 ? 'warning' : 'success'))
                    ->description('Rerata indikator outcome terisi')
                    ->descriptionIcon('heroicon-m-flag')
                    ->extraAttributes([
                        'x-on:click' => "\$wire.mountAction('viewScorecardDetail', { key: 'capaian_outcome', heading: 'Rincian Capaian Indikator Outcome' })",
                        'title' => 'Klik untuk melihat capaian indikator outcome per project',
                    ]),
            ])->columns(4)->columnSpanFull(),
        ];

        // Conditional Keuangan approval row
        if ($user && $user->hasRole(['SUPER_ADMIN', 'KEUANGAN'])) {
            $groups[] = Group::make([
                Stat::make('Butuh Approval Keuangan', $stats['approval_keuangan']['count'])
                    ->chart($stats['approval_keuangan']['trend'])
                    ->color($stats['approval_keuangan']['count'] > 0 ? 'danger' : 'success')
                    ->description('Pencairan + Honor')
                    ->descriptionIcon($stats['approval_keuangan']['count'] > 0 ? 'heroicon-m-exclamation-circle' : 'heroicon-m-check-circle')
                    ->extraAttributes([
                        'x-on:click' => "\$wire.mountAction('viewScorecardDetail', { key: 'approval_keuangan', heading: 'Antrean Approval Finance' })",
                        'title' => 'Klik untuk melihat antrean pencairan dana & honor kegiatan',
                    ]),
            ])->columns(1)->columnSpanFull();
        }

        return $groups;
    }
}
