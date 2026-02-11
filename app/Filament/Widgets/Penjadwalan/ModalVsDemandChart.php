<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Traits\HasKelasFilter;
use App\Traits\UpdatesChartOnFilterChange;
use App\Utils\DemandJpFromActivities;
use App\Utils\JpCalculator;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersSchema;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class ModalVsDemandChart extends ApexChartWidget
{
    use HasFiltersSchema;
    use HasKelasFilter;
    use UpdatesChartOnFilterChange;

    protected static ?string $chartId = 'modalVsDemandChart';
    protected static ?string $heading = 'Perbandingan Modal vs Demand JP';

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
        $kelas = $this->getSelectedKelas(); // with jamIstirahat (default)

        [$modalJpSekolah, $baselineJpP1, $demandJp, $selisih] = $this->calcModalDemand($orgId, $kelas);

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 320,
                'toolbar' => ['show' => false],
            ],
            'series' => [
                [
                    'name' => 'JP',
                    'data' => [
                        round($modalJpSekolah, 2),
                        round($demandJp, 2),
                        round($selisih, 2),
                    ],
                ],
            ],
            'xaxis' => [
                'categories' => ['Modal JP', 'Demand JP', 'Selisih'],
            ],
            'dataLabels' => [
                'enabled' => true,
            ],
        ];
    }

    private function calcModalDemand(int $orgId, ?Kelas $kelas): array
    {
        if (! $kelas) {
            return [0.0, 0.0, 0.0, 0.0];
        }

        $durasiPerJp = max(1, (int) $kelas->durasi_per_jp);

        // ✅ Reuse: hari efektif + JP total sekolah + JP total pembelajaran
        $jp = app(JpCalculator::class)->calcAll($orgId, $kelas);

        $modalJpSekolah = (float) ($jp['kalkulasi']['jp_total_sekolah'] ?? 0.0);
        $baselineJpP1   = (float) ($jp['kalkulasi']['jp_total_pembelajaran'] ?? 0.0);

        // ✅ Demand tambahan = overlap P2-4 terhadap jam P1 (skip libur + filter jenjang)
        $overlap = app(DemandJpFromActivities::class)->calculate(
            organizationId: $orgId,
            jamMulaiP1: (string) $kelas->jam_efektif_mulai_pembelajaran,
            jamSelesaiP1: (string) $kelas->jam_efektif_selesai_pembelajaran,
            durasiPerJpMenit: $durasiPerJp,
            jenjangId: $kelas->id_jenjang ? (int) $kelas->id_jenjang : null,
        );

        $overlapTotal = (float) ($overlap['total_overlap_jp'] ?? 0.0);

        $demandJp = $baselineJpP1 + $overlapTotal;
        $selisih  = $modalJpSekolah - $demandJp;

        return [$modalJpSekolah, $baselineJpP1, $demandJp, $selisih];
    }
}
