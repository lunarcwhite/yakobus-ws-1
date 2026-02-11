<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Utils\DemandJpFromActivities;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersSchema;
use Illuminate\Support\Facades\Auth;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Filament\Support\RawJs;

class DistribusiPrioritasChart extends ApexChartWidget
{
    use HasFiltersSchema;

    protected static ?string $chartId = 'distribusiPrioritasChart';
    protected static ?string $heading = 'Distribusi Durasi (JP) per Prioritas';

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

        $kelas = $kelasId
            ? Kelas::query()->with('jamIstirahat')->find($kelasId)
            : null;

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
            // untuk donut/pie: val = persentase
            return new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: 1,
                maximumFractionDigits: 1
            }).format(val) + '%';
        },
        style: {
            fontSize: '10px'
        }
    }
}
JS);
    }


    private function calcJpByPriority(int $orgId, ?Kelas $kelas): array
    {
        if (! $kelas) return [0.0, 0.0, 0.0, 0.0];

        $durasiPerJp = max(1, (int) $kelas->durasi_per_jp);

        // Hari efektif (Tahap 1)
        $hariEfektifRaw = PenjadwalanEfektif::query()
            ->where('id_unit', $orgId)
            ->distinct('tanggal_mulai')
            ->count('tanggal_mulai');

        $nationalDays = PenjadwalanHariLibur::query()
            ->get(['start_date', 'end_date'])
            ->flatMap(function ($row) {
                $start = Carbon::parse($row->start_date)->startOfDay();
                $end   = Carbon::parse($row->end_date ?? $row->start_date)->startOfDay();
                return collect(CarbonPeriod::create($start, $end))->map(fn($d) => $d->toDateString());
            })
            ->unique()
            ->count();

        $foundationDays = PenjadwalanHariPondasi::query()
            ->get(['start_date', 'end_date'])
            ->flatMap(function ($row) {
                $start = Carbon::parse($row->start_date)->startOfDay();
                $end   = Carbon::parse($row->end_date ?? $row->start_date)->startOfDay();
                return collect(CarbonPeriod::create($start, $end))->map(fn($d) => $d->toDateString());
            })
            ->unique()
            ->count();

        $hariEfektif = max(0, $hariEfektifRaw - ($nationalDays + $foundationDays));

        // Baseline P1: hariEfektif * (durasi pembelajaran bersih / durasiPerJp)
        $istirahatMenit = 0;
        foreach ($kelas->jamIstirahat ?? [] as $ist) {
            $istirahatMenit += $this->minutesDiff($ist->jam_mulai, $ist->jam_selesai);
        }

        $durasiBelajar = $this->minutesDiff($kelas->jam_efektif_mulai_pembelajaran, $kelas->jam_efektif_selesai_pembelajaran);
        $belajarBersih = max(0, $durasiBelajar - $istirahatMenit);

        $jpPerHariBelajar = $belajarBersih / $durasiPerJp;
        $jpP1 = $hariEfektif * $jpPerHariBelajar;

        // P2-4: dari overlap service
        $overlap = app(DemandJpFromActivities::class)->calculate(
            organizationId: $orgId,
            jamMulaiP1: (string) $kelas->jam_efektif_mulai_pembelajaran,
            jamSelesaiP1: (string) $kelas->jam_efektif_selesai_pembelajaran,
            durasiPerJpMenit: $durasiPerJp,
        );

        $by = $overlap['by_priority'] ?? [2 => 0, 3 => 0, 4 => 0];

        return [
            (float) $jpP1,
            (float) ($by[2] ?? 0),
            (float) ($by[3] ?? 0),
            (float) ($by[4] ?? 0),
        ];
    }

    private function minutesDiff(?string $mulai, ?string $selesai): int
    {
        if (! $mulai || ! $selesai) return 0;

        $m = Carbon::parse($mulai);
        $s = Carbon::parse($selesai);

        $diff = $m->diffInMinutes($s, false);
        return $diff > 0 ? $diff : 0;
    }
}
