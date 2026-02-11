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

class ModalVsDemandChart extends ApexChartWidget
{
    use HasFiltersSchema;

    protected static ?string $chartId = 'modalVsDemandChart';
    protected static ?string $heading = 'Perbandingan Modal vs Demand JP';

    public function filters(): array
    {
        $orgId = Auth::user()->id_organization;

        // Ambil ID kelas pertama sebagai default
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

        $defaultKelasId = Kelas::query()
            ->where('id_organization', $orgId)
            ->orderBy('nama_kelas')
            ->value('id');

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

    // penting: supaya begitu dropdown berubah chart ikut update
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
            'dataLabels' => ['enabled' => true],
        ];
    }

    private function calcModalDemand(int $orgId, ?Kelas $kelas): array
    {
        if (! $kelas) {
            return [0.0, 0.0, 0.0, 0.0];
        }

        $durasiPerJp = max(1, (int) $kelas->durasi_per_jp);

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

        // total istirahat menit
        $istirahatMenit = 0;
        foreach ($kelas->jamIstirahat ?? [] as $ist) {
            $istirahatMenit += $this->minutesDiff($ist->jam_mulai, $ist->jam_selesai);
        }

        $durasiSekolah = $this->minutesDiff($kelas->jam_mulai_sekolah, $kelas->jam_selesai_sekolah);
        $durasiBelajar = $this->minutesDiff($kelas->jam_efektif_mulai_pembelajaran, $kelas->jam_efektif_selesai_pembelajaran);

        $sekolahBersih = max(0, $durasiSekolah - $istirahatMenit);
        $belajarBersih = max(0, $durasiBelajar - $istirahatMenit);

        $jpPerHariSekolah = $sekolahBersih / $durasiPerJp;
        $jpPerHariBelajar = $belajarBersih / $durasiPerJp;

        $modalJpSekolah = $hariEfektif * $jpPerHariSekolah;
        $baselineJpP1   = $hariEfektif * $jpPerHariBelajar;

        $overlap = app(DemandJpFromActivities::class)->calculate(
            organizationId: $orgId,
            jamMulaiP1: (string) $kelas->jam_efektif_mulai_pembelajaran,
            jamSelesaiP1: (string) $kelas->jam_efektif_selesai_pembelajaran,
            durasiPerJpMenit: $durasiPerJp,
        );

        $overlapTotal = (float) ($overlap['total_overlap_jp'] ?? 0);

        $demandJp = $baselineJpP1 + $overlapTotal;
        $selisih  = $modalJpSekolah - $demandJp;

        return [$modalJpSekolah, $baselineJpP1, $demandJp, $selisih];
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
