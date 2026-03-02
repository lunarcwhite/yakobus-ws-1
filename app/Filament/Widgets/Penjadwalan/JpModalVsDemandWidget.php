<?php

namespace App\Filament\Widgets\Penjadwalan;

use Filament\Widgets\ChartWidget;
use App\Models\Kelas;
use App\Utils\Penjadwalan\JpCalculator;

class JpModalVsDemandWidget extends ChartWidget
{
    protected function getData(): array
    {
        $orgId = auth()->user()->id_organization;

        $jpService = app(JpCalculator::class);

        $kelasList = Kelas::query()
            ->where('id_organization', $orgId)
            ->orderBy('nama_kelas')
            ->get(['id', 'nama_kelas']);

        $labels = [];
        $supplyData = [];
        $demandData = [];

        foreach ($kelasList as $kelas) {
            $labels[] = $kelas->nama_kelas;

            $supplyData[] = $jpService->hitungJpSupplyPerKelas($kelas->id);
            $demandData[] = $jpService->hitungJpDemandPerKelas($kelas->id);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Modal JP',
                    'data' => $supplyData,
                ],
                [
                    'label' => 'Demand JP',
                    'data' => $demandData,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
