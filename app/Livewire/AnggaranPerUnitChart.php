<?php

namespace App\Livewire;

use App\Models\Organization;
use App\Models\ProgramKerja;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Filament\Support\RawJs;

class AnggaranPerUnitChart extends ApexChartWidget
{
    protected static ?string $chartId = 'anggaranPerUnitChart';

    protected static ?string $heading = 'Budget overview';

    protected static ?string $subheading = 'Total budget per unit/division';

    protected static ?int $sort = 3;

    public ?string $filter = '6';

    protected string|int|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::user()->hasAnyRole(['PLH', 'SUPER_ADMIN']);
    }

    protected function getFilters(): ?array
    {
        // Tambahkan opsi "Pilih Semua" di awal array
        return [
            '' => 'Pilih Semua',
        ] + ProgramKerja::getStatusOptions()->toArray();
    }

    protected function getSubheading(): ?string
    {
        $options = ProgramKerja::getStatusOptions();
        // Jika filter ada di dalam daftar opsi, tampilkan labelnya, jika tidak tampilkan 'All Status'
        $statusLabel = isset($options[$this->filter]) ? $options[$this->filter] : 'Semua Status';

        return "Total budget per unit/division - Filter: {$statusLabel}";
    }

    protected function getOptions(): array
    {
        $activeStatus = $this->filter;

        $organizations = Organization::whereNotIn('nama_organization', ['Executive Director', 'FO'])
            ->get()
            ->map(function ($org) use ($activeStatus) {
                $query = $org->anggaranUnit();

                // Jika activeStatus memiliki nilai (0, 1, 2, dst), jalankan filter.
                // Jika activeStatus kosong (''), maka query whereHas tidak dijalankan (ambil semua).
                if (filled($activeStatus)) {
                    $query->whereHas('programKerja', function ($q) use ($activeStatus) {
                        $q->where('status_approval', $activeStatus);
                    });
                }

                $total = $query->sum(DB::raw('q1_kuantitas * q2_frekuensi * q3_volume * harga_satuan'));

                return [
                    'name' => $org->nama_organization,
                    'total' => (float) $total
                ];
            })
            ->sortByDesc('total')
            ->values();

        $labels = $organizations->pluck('name')->toArray();
        $counts = $organizations->pluck('total')->map(fn($v) => (float) $v)->toArray();

        $grandTotal = $organizations->sum('total');
        $formattedTotal = 'Rp ' . number_format($grandTotal, 0, ',', '.');

        // Update Heading secara dinamis melalui properti static (opsional) atau gunakan variabel
        static::$heading = "Budget Overview - Total: $formattedTotal";

        // Jika tidak ada data, berikan data dummy untuk testing
        if (empty($labels)) {
            $labels = ['No Data'];
            $counts = [0];
        }

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 500,
                'toolbar' => ['show' => false],
            ],
            'series' => [
                [
                    'name' => 'Total budget',
                    'data' => $counts,
                ],
            ],
            'xaxis' => [
                'categories' => $labels,
            ],

            'tooltip' => [
                'theme' => 'light',
            ],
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
