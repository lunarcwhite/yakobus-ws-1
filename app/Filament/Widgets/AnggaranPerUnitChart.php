<?php

namespace App\Filament\Widgets;

use App\Models\Organization;
use App\Models\ProgramKerja;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class AnggaranPerUnitChart extends ApexChartWidget
{
    protected static ?string $chartId = 'anggaranPerUnitChart';

    protected static ?string $heading = 'Budget overview';

    protected static ?string $subheading = 'Total budget per unit/division';

    protected static ?int $sort = 3;

    protected string|int|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::user()->hasAnyRole(['PLH', 'SUPER_ADMIN']);
    }

    protected function getFormSchema(): array
    {
        return [
            Select::make('status')
                ->label('Status Approval')
                ->options(ProgramKerja::getStatusOptions())
                ->placeholder('All Status'),
        ];
    }

    protected function getOptions(): array
    {
        $status = $this->filterFormData['status'] ?? null;

        // Ambil data organization dengan total anggaran
        $organizations = Organization::whereNotIn('nama_organization', ['Executive Director', 'FO'])
            ->get()
            ->map(function ($org) use ($status) {
                // Hitung total anggaran berdasarkan status
                $query = $org->anggaranUnit();

                if ($status) {
                    $query->whereHas('programKerja', function ($q) use ($status) {
                        $q->where('status_approval', $status);
                    });
                }

                $total = $query->sum(DB::raw('q1_kuantitas * q2_frekuensi * q3_volume * harga_satuan'));

                return [
                    'name' => $org->nama_organization,
                    'total' => (float) $total
                ];
            })
            ->filter(fn($org) => $org['total'] > 0) // Hanya tampilkan yang punya anggaran
            ->sortByDesc('total')
            ->values();

        $labels = $organizations->pluck('name')->toArray();
        $counts = $organizations->pluck('total')->map(fn($v) => (float) $v)->toArray();

        // Aesthetic Color Palette
        $primaryColor = '#10B981'; // Green (atau ganti dengan warna lain)

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 500,
                'toolbar' => ['show' => false],
                'fontFamily' => 'inherit',
                'foreColor' => '#9ca3af',
                'animations' => [
                    'enabled' => true,
                    'easing' => 'easeinout',
                    'speed' => 800,
                ],
            ],

            'series' => [
                [
                    'name' => 'Total Anggaran',
                    'data' => $counts,
                ],
            ],

            'xaxis' => [
                'categories' => $labels,
                'labels' => [
                    'style' => [
                        'fontSize' => '12px',
                        'fontWeight' => 600,
                        'fontFamily' => 'inherit',
                    ],
                ],
                'axisBorder' => ['show' => false],
                'axisTicks' => ['show' => false],
            ],

            'yaxis' => [
                'labels' => [
                    'style' => [
                        'fontSize' => '12px',
                        'fontFamily' => 'inherit',
                    ],
                    'formatter' => 'function(value) {
                        return new Intl.NumberFormat("id-ID", {
                            style: "currency",
                            currency: "IDR",
                            notation: "compact",
                            minimumFractionDigits: 0,
                            maximumFractionDigits: 1
                        }).format(value);
                    }',
                ],
            ],

            'plotOptions' => [
                'bar' => [
                    'borderRadius' => 6,
                    'borderRadiusApplication' => 'end',
                    'columnWidth' => '55%',
                    'dataLabels' => [
                        'position' => 'top',
                    ],
                ],
            ],

            'dataLabels' => [
                'enabled' => true,
                'formatter' => 'function(value) {
                    return new Intl.NumberFormat("id-ID", {
                        style: "currency",
                        currency: "IDR",
                        notation: "compact",
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 1
                    }).format(value);
                }',
                'style' => [
                    'colors' => ['#fff'],
                    'fontSize' => '16px',
                    'fontWeight' => 700,
                ],
                'background' => ['enabled' => false],
            ],

            'colors' => [$primaryColor],

            'fill' => [
                'type' => 'gradient',
                'gradient' => [
                    'shade' => 'light',
                    'type' => 'vertical',
                    'shadeIntensity' => 0.2,
                    'opacityFrom' => 1,
                    'opacityTo' => 0.7,
                    'stops' => [0, 100],
                ],
            ],

            'grid' => [
                'borderColor' => '#e5e7eb',
                'strokeDashArray' => 4,
                'xaxis' => ['lines' => ['show' => false]],
                'yaxis' => ['lines' => ['show' => true]],
                'padding' => [
                    'top' => 0,
                    'right' => 0,
                    'bottom' => 0,
                    'left' => 10,
                ],
            ],

            'tooltip' => [
                'theme' => 'light',
                'y' => [
                    'formatter' => 'function(value) {
                        return new Intl.NumberFormat("id-ID", {
                            style: "currency",
                            currency: "IDR",
                            minimumFractionDigits: 0,
                            maximumFractionDigits: 0
                        }).format(value);
                    }',
                ],
            ],
        ];
    }
}
