<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\ProgramKerja;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class DistribusiPrioritasWidget extends ApexChartWidget
{
    protected static ?string $chartId = 'DistribusiPrioritasWidget';

    protected static ?string $heading = 'Distribusi Prioritas Project';

    protected static bool $isLazy = true; // untuk test supaya langsung render

    protected function getOptions(): array
    {
        $orgId = auth()->user()->id_organization;

        $data = ProgramKerja::query()
            ->where('program_kerja.id_organization', $orgId)
            ->join('kategori_outcomes', 'program_kerja.id_kategori_outcome', '=', 'kategori_outcomes.id')
            ->join('pj_categories', 'kategori_outcomes.id_pj_categories', '=', 'pj_categories.id')
            ->selectRaw('pj_categories.priority, count(*) as total')
            ->groupBy('pj_categories.priority')
            ->orderBy('pj_categories.priority')
            ->pluck('total', 'pj_categories.priority')
            ->toArray();

        // Biar apex tetap punya data (kalau kosong, pie chart bisa “blank”)
        if (empty($data)) {
            $data = [1 => 0];
        }

        return [
            'chart' => [
                'type' => 'donut',
                'height' => 320,
            ],
            'plotOptions' => [
                'pie' => [
                    'donut' => [
                        'labels' => [
                            'show' => true,
                            'total' => [
                                'show' => true,
                                'label' => 'Total',
                            ],
                        ],
                    ],
                ],
            ],
            'series' => array_values($data),
            'labels' => array_map(fn($p) => "Prioritas {$p}", array_keys($data)),
            'legend' => [
                'position' => 'bottom',
            ],
        ];
    }
}
