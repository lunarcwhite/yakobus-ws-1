<?php

namespace App\Filament\Widgets\Keuangan;

use App\Utils\Finance\DashboardFinanceMetrics;
use App\Utils\Formater\FilamentNumberFormatter;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FinanceDisbursementStatsWidget extends BaseWidget
{
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $metrics = DashboardFinanceMetrics::getDisbursementMetrics();
        $fullyPaidPercentage = $metrics['fully_paid_percentage'];
        $realizationPercentage = $metrics['realization_percentage'];

        return [
            Stat::make(
                'Pengajuan Dicairkan Penuh (%)',
                $fullyPaidPercentage === null ? '—' : FilamentNumberFormatter::formatDecimal($fullyPaidPercentage, decimalSeparator: ',', thousandsSeparator: '.').'%'
            )
                ->description("{$metrics['fully_paid_count']} dari {$metrics['request_count']} pengajuan approved Finance sudah diambil/dibayar penuh"),
            Stat::make(
                'Realisasi Pencairan (%)',
                $realizationPercentage === null ? '—' : FilamentNumberFormatter::formatDecimal($realizationPercentage, decimalSeparator: ',', thousandsSeparator: '.').'%'
            )
                ->description(
                    FormatAngkaJadiMataUang::rupiah($metrics['paid_amount'])
                    .' dari '
                    .FormatAngkaJadiMataUang::rupiah($metrics['requested_amount'])
                    .' pengajuan approved Finance tercatat sudah diterima'
                ),
        ];
    }
}
