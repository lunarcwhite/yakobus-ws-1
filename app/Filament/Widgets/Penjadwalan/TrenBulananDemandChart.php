<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Traits\HasKelasFilter;
use App\Traits\UpdatesChartOnFilterChange;
use App\Utils\DemandJpFromActivities;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersSchema;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class TrenBulananDemandChart extends ApexChartWidget
{
    use HasFiltersSchema;
    use HasKelasFilter;
    use UpdatesChartOnFilterChange;

    protected static ?string $chartId = 'trenBulananDemandChart';
    protected static ?string $heading = 'Tren Bulanan Beban JP (Overlap P2–P4)';

    protected string|int|array $columnSpan = 'full';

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
        $kelas = $this->getSelectedKelas(with: []); // cukup

        if (! $kelas) {
            return [
                'chart' => ['type' => 'line', 'height' => 320, 'toolbar' => ['show' => false]],
                'series' => [['name' => 'Overlap JP (P2–P4)', 'data' => []]],
                'xaxis' => ['categories' => []],
            ];
        }

        $durasiPerJp = max(1, (int) $kelas->durasi_per_jp);

        $overlap = app(DemandJpFromActivities::class)->calculate(
            organizationId: $orgId,
            jamMulaiP1: (string) $kelas->jam_efektif_mulai_pembelajaran,
            jamSelesaiP1: (string) $kelas->jam_efektif_selesai_pembelajaran,
            durasiPerJpMenit: $durasiPerJp,
            jenjangId: $kelas->id_jenjang ? (int) $kelas->id_jenjang : null,
        );

        $monthly = $overlap['monthly'] ?? [];
        ksort($monthly);

        return [
            'chart' => [
                'type' => 'line',
                'height' => 320,
                'toolbar' => ['show' => false],
            ],
            'series' => [
                [
                    'name' => 'Overlap JP (P2–P4)',
                    'data' => array_map(
                        fn($v) => round((float) $v, 2),
                        array_values($monthly)
                    ),
                ],
            ],
            'xaxis' => [
                'categories' => array_keys($monthly),
            ],
            'stroke' => [
                'curve' => 'smooth',
                'width' => 3,
            ],
            'dataLabels' => [
                'enabled' => false,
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
                return new Intl.NumberFormat('id-ID', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }).format(val);
            }
        }
    },
    tooltip: {
        y: {
            formatter: function (val) {
                return new Intl.NumberFormat('id-ID', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }).format(val) + ' JP';
            }
        }
    }
}
JS);
    }
}
