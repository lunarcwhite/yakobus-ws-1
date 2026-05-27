<?php

namespace App\Filament\Widgets\Anggaran;


use App\Enums\StatusApproval;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Budget\BudgetStat;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Filament\Support\RawJs;

class AnggaranPerUnitChart extends ApexChartWidget
{
    use HasPageShield;

    protected static ?string $chartId = 'anggaranPerUnitChart';

    protected static ?string $heading = 'Budget overview';

    protected static ?string $subheading = 'Total budget per unit/division';

    protected static ?int $sort = 3;

    public ?string $filter = '6';

    protected string|int|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::user()->hasRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'PIC', 'PIC_EVENT']);
    }

    protected function getFilters(): ?array
    {
        // Tambahkan opsi "Pilih Semua" di awal array
        return [
            '' => 'Pilih Semua',
        ] + StatusApproval::getOptions();
    }

    protected function getSubheading(): ?string
    {
        $options = StatusApproval::getOptions();
        // Jika filter ada di dalam daftar opsi, tampilkan labelnya, jika tidak tampilkan 'All Status'
        $statusLabel = isset($options[$this->filter]) ? $options[$this->filter] : 'Semua Status';

        return "Total budget per unit/division - Filter: {$statusLabel}";
    }

    protected function getOptions(): array
    {
        // TINGGAL PANGGIL: Masukkan filter status dari dropdown ke dalam utility
        $distribusiUnit = BudgetStat::getBudgetPerUnit([
            'status_approval' => $this->filter
        ]);

        // Update Heading
        $grandTotal = $distribusiUnit->sum('total');
        $formattedTotal = FormatAngkaJadiMataUang::rupiah($grandTotal);
        static::$heading = "Budget Overview : $formattedTotal";

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 500,
                'toolbar' => ['show' => false],
            ],
            'series' => [
                [
                    'name' => 'Total budget',
                    'data' => $distribusiUnit->pluck('total')->toArray(),
                ],
            ],
            'xaxis' => [
                'categories' => $distribusiUnit->pluck('name')->toArray(),
            ],
            'tooltip' => ['theme' => 'light'],
        ];
    }

    protected function extraJsOptions(): ?RawJs
    {
        return RawJs::make(<<<'JS'
    {
        yaxis: {
            labels: {
                formatter: function (val) {
                    if (val >= 1000000000) {
                        return (val / 1000000000).toFixed(1).replace(/\.0$/, '') + ' Mlr';
                    }
                    if (val >= 1000000) {
                        return (val / 1000000).toFixed(1).replace(/\.0$/, '') + ' jt';
                    }
                    if (val >= 1000) {
                        return (val / 1000).toFixed(1).replace(/\.0$/, '') + ' rb';
                    }
                    return val;
                }
            }
        },
        dataLabels: {
            enabled: true,
            formatter: function (val) {
                if (val >= 1000000000) {
                    return (val / 1000000000).toFixed(1).replace(/\.0$/, '') + ' Mlr';
                }
                if (val >= 1000000) {
                    return (val / 1000000).toFixed(1).replace(/\.0$/, '') + ' jt';
                }
                if (val >= 1000) {
                    return (val / 1000).toFixed(1).replace(/\.0$/, '') + ' rb';
                }
                return val;
            },
            style: {
                fontSize: '10px',
            }
        },
        tooltip: {
            y: {
                formatter: function (val) {
                    return 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
                }
            }
        }
    }
    JS);
    }
}
