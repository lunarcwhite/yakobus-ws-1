<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Utils\DemandJpFromActivities;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersSchema;
use Illuminate\Support\Facades\Auth;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class TrenBulananDemandChart extends ApexChartWidget
{
    use HasFiltersSchema;

    protected static ?string $chartId = 'trenBulananDemandChart';
    protected static ?string $heading = 'Tren Bulanan Beban JP (Overlap P2–P4)';

    protected string|int|array $columnSpan = 'full';

    public function filters(): array
    {
        $orgId = Auth::user()->id_organization;

        $defaultKelasId = Kelas::query()
            ->where('id_organization', $orgId)
            ->orderBy('nama_kelas')
            ->value('id');

        return [
            'kelas_id' => $defaultKelasId,
        ];
    }

    public function filtersSchema(Schema $schema): Schema
    {
        $orgId = Auth::user()->id_organization;

        return $schema->components([
            Select::make('kelas_id')
                ->label('Kelas')
                ->options(
                    fn() => Kelas::query()
                        ->where('id_organization', $orgId)
                        ->orderBy('nama_kelas')
                        ->pluck('nama_kelas', 'id')
                        ->toArray()
                )
                ->live(),
        ]);
    }

    public function updatedFilters(): void
    {
        $this->updateOptions();
    }

    protected function getOptions(): array
    {
        $orgId = Auth::user()->id_organization;
        $kelasId = $this->filters['kelas_id'] ?? null;

        $kelas = $kelasId ? Kelas::query()->find($kelasId) : null;

        if (! $kelas) {
            return [
                'chart' => ['type' => 'line', 'height' => 320],
                'series' => [['name' => 'JP', 'data' => []]],
                'xaxis' => ['categories' => []],
            ];
        }

        $durasiPerJp = max(1, (int) $kelas->durasi_per_jp);

        $overlap = app(DemandJpFromActivities::class)->calculate(
            organizationId: $orgId,
            jamMulaiP1: (string) $kelas->jam_efektif_mulai_pembelajaran,
            jamSelesaiP1: (string) $kelas->jam_efektif_selesai_pembelajaran,
            durasiPerJpMenit: $durasiPerJp,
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
                    'data' => array_map(fn($v) => round((float) $v, 2), array_values($monthly)),
                ],
            ],
            'xaxis' => [
                'categories' => array_keys($monthly),
            ],
            'stroke' => [
                'curve' => 'smooth',
                'width' => 3,
            ],
            'dataLabels' => ['enabled' => false],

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
