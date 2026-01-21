<?php

namespace App\Livewire;

use App\Models\Organization;
use Illuminate\Support\Facades\Auth;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class ProkerPerUnitChart extends ApexChartWidget
{
    protected static ?string $chartId = 'prokerPerUnitChart';

    protected static ?string $heading = 'Project overview'; // More succinct heading

    protected static ?string $subheading = 'Total project per unit/division'; // Added subheading for context

    protected static ?int $sort = 2;

    protected string|int|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::user()->hasAnyRole(['PLH', 'SUPER_ADMIN']);
    }

    protected function getOptions(): array
    {
        $organizations = Organization::whereNotIn('nama_organization', ['Executive Director', 'FO'])->withCount('programKerja')
            ->orderByDesc('program_kerja_count')
            ->get();

        $labels = $organizations->pluck('nama_organization')->toArray();
        $counts = $organizations->pluck('program_kerja_count')->map(fn($v) => (int) $v)->toArray();

        // Aesthetic Color Palette (Matches Filament Default Primary)
        $primaryColor = '#F59E0B'; // Amber (or change to '#3b82f6' for Blue)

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
                    'name' => 'Program Kerja',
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
                // 'offsetY' => -50,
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
                    'formatter' => 'function (val) { return val + " Programs" }',
                ],
            ],
        ];
    }
}
