<?php

namespace App\Filament\Widgets\Anggaran;

use App\Models\Organization;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Budget\BudgetStat;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Illuminate\Support\Facades\Auth;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Filament\Support\RawJs;

class AnggaranPerBulanChart extends ApexChartWidget
{
    use HasPageShield;

    protected static ?string $chartId = 'anggaranPerBulanChart';
    protected static ?string $heading = 'Budget Perbulan Overview';
    protected static ?int $sort = 3;

    public ?string $filter = '';
    protected string|int|array $columnSpan = 'full';

    // public static function canView(): bool
    // {
    //     return Auth::user()->hasAnyRole(['KEPALA_UNIT', 'UNIT', 'PLH', 'SUPER_ADMIN', 'PIC']);
    // }

    protected function getFilters(): ?array
    {
        $user = auth()->user();

        if ($user->hasAnyRole(['PLH', 'SUPER_ADMIN'])) {
            return [
                '' => 'Semua unit/division',
            ] + Organization::query()
                ->whereNotIn('nama_organization', ['Executive Director', 'FO'])
                ->orderBy('nama_organization')
                ->pluck('nama_organization', 'id')
                ->toArray();
        }

        $org = Organization::find($user->id_organization);
        return [
            (string) $user->id_organization => $org?->nama_organization ?? 'Unit/division Saya',
        ];
    }

    protected function getHeading(): string
    {
        // Menggunakan GrandTotal dari QueryUtils untuk heading dinamis
        $total = BudgetStat::getBudgetPerMonth([
            'organization_id' => $this->filter
        ])->sum('total');

        return "Budget Overview : " . FormatAngkaJadiMataUang::rupiah($total);
    }

    protected function getSubheading(): ?string
    {
        $user = auth()->user();
        $orgId = filled($this->filter) ? $this->filter : $user->id_organization;

        if (blank($orgId)) {
            return "Distribusi budget unit/division per bulan";
        }

        $org = Organization::find($orgId);
        return "Unit/division: " . ($org?->nama_organization ?? 'Seluruh unit');
    }

    protected function getOptions(): array
    {
        // Memanggil fungsi distribusi yang sudah kita buat di QueryUtils
        $distribusiBulan = BudgetStat::getBudgetPerMonth([
            'organization_id' => $this->filter
        ]);

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 450,
                'toolbar' => ['show' => false],
            ],
            'series' => [
                [
                    'name' => 'Total Budget',
                    'data' => $distribusiBulan->pluck('total')->toArray(),
                ],
            ],
            'xaxis' => [
                'categories' => $distribusiBulan->pluck('name')->toArray(),
                'labels' => [
                    'style' => ['fontWeight' => 500]
                ]
            ],
            'colors' => ['#0ea5e9'], // Warna biru modern (tailwind sky-500)
            'plotOptions' => [
                'bar' => [
                    'borderRadius' => 4,
                    'columnWidth' => '45%',
                ],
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
                        if (val >= 1000000000) return (val / 1000000000).toFixed(1) + ' M';
                        if (val >= 1000000) return (val / 1000000).toFixed(1) + ' jt';
                        if (val >= 1000) return (val / 1000).toFixed(1) + ' rb';
                        return val;
                    }
                }
            },
            dataLabels: {
                enabled: true,
                formatter: function (val) {
                    if (val === 0) return '';
                    if (val >= 1000000000) return (val / 1000000000).toFixed(1) + ' M';
                    if (val >= 1000000) return (val / 1000000).toFixed(1) + ' jt';
                    if (val >= 1000) return (val / 1000).toFixed(1) + ' rb';
                    return val;
                },
                style: { fontSize: '11px'}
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
