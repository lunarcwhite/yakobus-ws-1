<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Models\TanggalPelaksanaanKegiatan;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersSchema;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class TrenJpBulananWidget extends ApexChartWidget
{
    use HasPageShield;

    use HasFiltersSchema;

    protected static ?string $chartId = 'TrenJpBulananWidget';

    protected static ?string $heading = 'Tren JP Bulanan (per Kelas)';

    public function filtersSchema(Schema $schema): Schema
    {
        $orgId = auth()->user()->id_organization;

        $kelasOptions = Kelas::query()
            ->where('id_organization', $orgId)
            ->orderBy('nama_kelas')
            ->pluck('nama_kelas', 'id')
            ->toArray();

        $defaultKelasId = array_key_first($kelasOptions);

        return $schema->components([
            Select::make('id_kelas')
                ->label('Pilih Kelas')
                ->options($kelasOptions)
                ->default($defaultKelasId)
                ->searchable()
                ->native(false),
        ]);
    }

    public function updatedInteractsWithSchemas(string $statePath): void
    {
        $this->updateOptions();
    }

    protected function getOptions(): array
    {
        $orgId = auth()->user()->id_organization;

        $idKelas = $this->filters['id_kelas'] ?? null;
        if (!$idKelas) {
            return [
                'chart' => ['type' => 'line', 'height' => 360],
                'series' => [],
                'xaxis' => ['categories' => []],
            ];
        }

        $kelas = Kelas::with('jenjang')
            ->where('id_organization', $orgId)
            ->findOrFail($idKelas);

        $durasiPerJp = (float) $kelas->durasi_per_jp;
        $idJenjang = $kelas->jenjang->id;

        $events = TanggalPelaksanaanKegiatan::query()
            ->whereHas('sasaranPeserta', fn($q) => $q->where('id_jenjang', $idJenjang))
            ->whereHas('programKerja.kategoriOutcome', fn($q) => $q->where('id_pj_categories', "cat-3"))
            ->get(['tanggal_mulai_kegiatan', 'tanggal_selesai_kegiatan', 'jam_mulai', 'jam_selesai']);

        $data = [];

        foreach ($events as $event) {
            $monthKey = Carbon::parse($event->tanggal_mulai_kegiatan)->format('Y-m');

            $mulai = Carbon::parse($event->tanggal_mulai_kegiatan . ' ' . $event->jam_mulai);
            $selesai = Carbon::parse($event->tanggal_selesai_kegiatan . ' ' . $event->jam_selesai);

            if ($selesai->lessThanOrEqualTo($mulai)) {
                continue;
            }

            $menit = $mulai->diffInMinutes($selesai);
            $jp = $durasiPerJp > 0 ? ($menit / $durasiPerJp) : 0;

            $data[$monthKey] = ($data[$monthKey] ?? 0) + $jp;
        }

        ksort($data);

        $categories = array_map(
            fn($ym) => Carbon::createFromFormat('Y-m', $ym)->translatedFormat('M Y'),
            array_keys($data)
        );

        return [
            'chart' => [
                'type' => 'line',
                'height' => 360,
                'toolbar' => ['show' => false],
            ],
            'series' => [
                [
                    'name' => 'Total JP',
                    'data' => array_values($data),
                ],
            ],
            'xaxis' => [
                'categories' => $categories,
            ],
            'stroke' => [
                'curve' => 'smooth',
                'width' => 3,
            ],
            'dataLabels' => [
                'enabled' => false,
            ],
            'tooltip' => [
                'y' => [
                    'formatter' => "function (val) { return val.toFixed(1) + ' JP'; }",
                ],
            ],
            'legend' => [
                'position' => 'bottom',
            ],
        ];
    }
}
