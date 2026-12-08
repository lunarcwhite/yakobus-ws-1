<?php

namespace App\Filament\Widgets\Keuangan;

use App\Utils\Finance\DashboardFinanceMetrics;
use App\Utils\Formater\FilamentNumberFormatter;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Filament\Schemas\Components\Group;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FinanceMonitoringStatsWidget extends BaseWidget
{
    use InteractsWithPageFilters;

    protected ?string $pollingInterval = null;

    protected string|int|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasActiveRole('KEUANGAN') ?? false;
    }

    protected function getStats(): array
    {
        $rawOrg = $this->pageFilters['organization_id'] ?? null;
        $organizationId = filled($rawOrg) ? (int) $rawOrg : null;

        $budget = DashboardFinanceMetrics::getBudgetMonitoringMetrics($organizationId);
        $disbursement = DashboardFinanceMetrics::getDisbursementMetrics($organizationId);
        $queues = DashboardFinanceMetrics::getQueueCounts($organizationId);

        $serapanPct = $budget['serapan_persen'];
        $serapanLabel = $serapanPct === null
            ? '—'
            : FilamentNumberFormatter::formatDecimal($serapanPct, decimalSeparator: ',', thousandsSeparator: '.') . '%';

        $realizationPct = $disbursement['realization_percentage'];
        $realizationLabel = $realizationPct === null
            ? '—'
            : FilamentNumberFormatter::formatDecimal($realizationPct, decimalSeparator: ',', thousandsSeparator: '.') . '%';

        $lpjPct = $budget['lpj_compliance_pct'];
        $lpjLabel = $lpjPct === null
            ? '—'
            : FilamentNumberFormatter::formatDecimal($lpjPct, decimalSeparator: ',', thousandsSeparator: '.') . '%';

        $sisaPlafon = $budget['sisa_plafon'];
        $plafonColor = $sisaPlafon < 0 ? 'danger' : ($serapanPct !== null && $serapanPct >= 85 ? 'warning' : 'success');

        return [
            Group::make([
                Stat::make('Anggaran vs Plafon Unit', FormatAngkaJadiMataUang::rupiah($budget['real_budget']))
                    ->color($plafonColor)
                    ->description(
                        'Plafon: ' . FormatAngkaJadiMataUang::rupiah($budget['plafon'])
                        . ' · Sisa: ' . FormatAngkaJadiMataUang::rupiah($sisaPlafon)
                        . " ({$serapanLabel})"
                    )
                    ->descriptionIcon('heroicon-m-banknotes'),

                Stat::make('Realisasi Pencairan', $realizationLabel)
                    ->color($realizationPct !== null && $realizationPct < 50 ? 'warning' : 'info')
                    ->description(
                        FormatAngkaJadiMataUang::rupiah($disbursement['paid_amount'])
                        . ' dari ' . FormatAngkaJadiMataUang::rupiah($disbursement['requested_amount'])
                        . " ({$disbursement['fully_paid_count']}/{$disbursement['request_count']} lunas)"
                    )
                    ->descriptionIcon('heroicon-m-arrow-up-right'),

                Stat::make('Kepatuhan LPJ', $lpjLabel)
                    ->color($lpjPct !== null && $lpjPct < 50 ? 'warning' : 'success')
                    ->description(
                        "{$budget['lpj_submitted_count']} dari {$budget['lpj_eligible_count']} kegiatan diajukan"
                        . " · {$budget['lpj_approved_count']} disetujui"
                    )
                    ->descriptionIcon('heroicon-m-clipboard-document-check'),

                Stat::make('Cash In & Defisit', FormatAngkaJadiMataUang::rupiah($budget['cash_in_total']))
                    ->color($budget['defisit_total'] > 0 ? 'warning' : 'success')
                    ->description('Pengembalian kas · Defisit: ' . FormatAngkaJadiMataUang::rupiah($budget['defisit_total']))
                    ->descriptionIcon('heroicon-m-scale'),
            ])->columns(4)->columnSpanFull(),

            Group::make([
                Stat::make('Antrean Proposal', $queues['proposal'])
                    ->color($queues['proposal'] > 0 ? 'warning' : 'success')
                    ->description('Menunggu approval Finance')
                    ->descriptionIcon($queues['proposal'] > 0 ? 'heroicon-m-clock' : 'heroicon-m-check-circle'),

                Stat::make('Antrean Pencairan & Transfer', $queues['pencairan'])
                    ->color($queues['pencairan'] > 0 ? 'danger' : 'success')
                    ->description('Pending approval / belum cair')
                    ->descriptionIcon($queues['pencairan'] > 0 ? 'heroicon-m-exclamation-circle' : 'heroicon-m-check-circle'),

                Stat::make('Antrean Honor', $queues['honor'])
                    ->color($queues['honor'] > 0 ? 'warning' : 'success')
                    ->description('Menunggu approval Keuangan')
                    ->descriptionIcon($queues['honor'] > 0 ? 'heroicon-m-user-group' : 'heroicon-m-check-circle'),

                Stat::make('Antrean LPJ', $queues['lpj'])
                    ->color($queues['lpj'] > 0 ? 'warning' : 'success')
                    ->description('Menunggu verifikasi Keuangan')
                    ->descriptionIcon($queues['lpj'] > 0 ? 'heroicon-m-document-check' : 'heroicon-m-check-circle'),
            ])->columns(4)->columnSpanFull(),
        ];
    }
}
