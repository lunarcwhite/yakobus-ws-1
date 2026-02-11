<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Traits\HasKelasFilter;
use App\Traits\UpdatesChartOnFilterChange;
use App\Utils\DemandJpFromActivities;
use App\Utils\JpCalculator;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersSchema;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class DistribusiPrioritasChart extends ApexChartWidget
{
    use HasFiltersSchema;
    use HasKelasFilter;
    use UpdatesChartOnFilterChange;

    protected static ?string $chartId = 'distribusiPrioritasChart';
    protected static ?string $heading = 'Distribusi Durasi (JP) per Prioritas';

    public function filters(): array
    {
        return [
            'kelas_id' => $this->getDefaultKelasId(),
        ];
    }

    public function filtersSchema(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('kelas_id')
                ->label('Kelas')
                ->options(fn() => $this->getKelasOptions())
                ->default(fn() => (string) ($this->getDefaultKelasId() ?? ''))
                ->live(),
        ]);
    }

    protected function getOptions(): array
    {
        $orgId = $this->getOrgId();
        $kelas = $this->getSelectedKelas(); // default with jamIstirahat

        [$jpP1, $jpP2, $jpP3, $jpP4] = $this->calcJpByPriority($orgId, $kelas);

        return [
            'chart' => [
                'type' => 'donut',
                'height' => 320,
            ],
            'labels' => ['Prioritas 1', 'Prioritas 2', 'Prioritas 3', 'Prioritas 4'],
            'series' => [
                round($jpP1, 2),
                round($jpP2, 2),
                round($jpP3, 2),
                round($jpP4, 2),
            ],
            'legend' => [
                'position' => 'bottom',
            ],
            'dataLabels' => [
                'enabled' => true,
            ],
        ];
    }

    protected function extraJsOptions(): ?RawJs
    {
        return RawJs::make(<<<'JS'
{
    tooltip: {
        y: {
            formatter: function (val) {
                return new Intl.NumberFormat('id-ID', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }).format(val) + ' JP';
            }
        }
    },
    dataLabels: {
        enabled: true,
        formatter: function (val) {
            return new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: 1,
                maximumFractionDigits: 1
            }).format(val) + '%';
        },
        style: { fontSize: '10px' }
    }
}
JS);
    }

    private function calcJpByPriority(int $orgId, ?Kelas $kelas): array
    {
        if (! $kelas) {
            return [0.0, 0.0, 0.0, 0.0];
        }

        $durasiPerJp = max(1, (int) $kelas->durasi_per_jp);

        // P1 baseline dari Tahap 1-2
        $jp = app(JpCalculator::class)->calcAll($orgId, $kelas);
        $jpP1 = (float) ($jp['kalkulasi']['jp_total_pembelajaran'] ?? 0.0);

        // P2-4 overlap terhadap jam P1 (skip libur + filter jenjang)
        $overlap = app(DemandJpFromActivities::class)->calculate(
            organizationId: $orgId,
            jamMulaiP1: (string) $kelas->jam_efektif_mulai_pembelajaran,
            jamSelesaiP1: (string) $kelas->jam_efektif_selesai_pembelajaran,
            durasiPerJpMenit: $durasiPerJp,
            jenjangId: (int) $kelas->id_jenjang,
        );

        $by = $overlap['by_priority'] ?? [2 => 0, 3 => 0, 4 => 0];

        return [
            $jpP1,
            (float) ($by[2] ?? 0),
            (float) ($by[3] ?? 0),
            (float) ($by[4] ?? 0),
        ];
    }
}
