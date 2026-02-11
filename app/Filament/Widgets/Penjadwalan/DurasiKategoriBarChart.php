<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanKategori;
use App\Traits\HasKelasFilter;
use App\Traits\UpdatesChartOnFilterChange;
use App\Utils\AcademicCalendar;
use App\Utils\JpCalculator;
use App\Utils\TimeMath;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersSchema;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class DurasiKategoriBarChart extends ApexChartWidget
{
    use HasFiltersSchema;
    use HasKelasFilter;
    use UpdatesChartOnFilterChange;

    protected static ?string $chartId = 'durasiKategoriBarChart';
    protected static ?string $heading = 'Durasi Total Tiap Kategori (Menit)';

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

    protected function extraJsOptions(): ?RawJs
    {
        return RawJs::make(<<<'JS'
{
    dataLabels: {
        enabled: true,
        formatter: function (val) {
            return new Intl.NumberFormat('id-ID').format(val);
        },
        style: { fontSize: '10px' }
    },
    tooltip: {
        y: {
            formatter: function (val) {
                return new Intl.NumberFormat('id-ID').format(val) + ' menit';
            }
        }
    },
    yaxis: {
        labels: {
            formatter: function (val) {
                return new Intl.NumberFormat('id-ID').format(val);
            }
        }
    }
}
JS);
    }

    protected function getOptions(): array
    {
        $orgId = $this->getOrgId();

        // butuh jamIstirahat untuk baseline durasi pembelajaran bersih
        $kelas = $this->getSelectedKelas(with: ['jamIstirahat']);
        $jenjangId = $kelas?->id_jenjang;

        // range & holidayDays
        $calendar = app(AcademicCalendar::class);
        [$minDate, $maxDate] = $calendar->getYearRange($orgId);
        $holidayDays = $calendar->countHolidayDays($minDate, $maxDate);

        // baseline dari JpCalculator
        $jp = app(JpCalculator::class)->calcAll($orgId, $kelas);
        $hariEfektif = (int) ($jp['kalkulasi']['hari_efektif'] ?? 0);
        $durasiPembelajaranBersih = (int) ($jp['durasi']['pembelajaran_bersih'] ?? 0);

        // 1) Seed durasi kategori: Hari Libur & Akademik Inti
        $durasiPerKategori = [
            'Hari Libur' => (int) ($holidayDays * $durasiPembelajaranBersih),
            'cat-1'      => (int) ($hariEfektif * $durasiPembelajaranBersih),
        ];

        // 2) Tambah aktivitas kategori lainnya (durasi menit total)
        foreach ($this->getActivities($orgId, $minDate, $maxDate, $jenjangId) as $act) {
            $catId = (string) $act->kategori;

            // cat-1 sudah dihitung dari hari efektif (biar sesuai sheet)
            if ($catId === 'cat-1') {
                continue;
            }

            $totalMenit = $this->calcActivityTotalMinutesInRange($act, $minDate, $maxDate);
            $durasiPerKategori[$catId] = ($durasiPerKategori[$catId] ?? 0) + $totalMenit;
        }

        // 3) Labels & values: Hari Libur + master kategori (priority)
        [$labels, $values] = $this->buildLabelsAndValues($durasiPerKategori);

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 360,
                'toolbar' => ['show' => false],
            ],
            'series' => [
                ['name' => 'Durasi (menit)', 'data' => $values],
            ],
            'xaxis' => [
                'categories' => $labels,
                'title' => ['text' => 'Kategori Program/Kegiatan'],
            ],
            'plotOptions' => [
                'bar' => ['columnWidth' => '45%'],
            ],
        ];
    }

    private function getActivities(int $orgId, ?string $minDate, ?string $maxDate, ?int $jenjangId)
    {
        return PenjadwalanAktivitas::query()
            ->whereHas('programKerja', fn($q) => $q->where('id_organization', $orgId))
            ->when($jenjangId, function ($q) use ($jenjangId) {
                $q->whereHas('programKerja.sasaranPeserta', fn($qq) => $qq->where('id_jenjang', $jenjangId));
            })
            ->when($minDate && $maxDate, function ($q) use ($minDate, $maxDate) {
                $q->whereDate('tanggal_mulai', '<=', $maxDate)
                    ->whereDate('tanggal_selesai', '>=', $minDate);
            })
            ->get(['kategori', 'tanggal_mulai', 'tanggal_selesai', 'jam_mulai', 'jam_selesai']);
    }

    private function buildLabelsAndValues(array $durasiPerKategori): array
    {
        $cats = PenjadwalanKategori::query()
            ->orderBy('priority')
            ->get(['id', 'name']);

        $labels = ['Hari Libur'];
        $values = [(int) ($durasiPerKategori['Hari Libur'] ?? 0)];

        foreach ($cats as $cat) {
            $labels[] = $cat->name;
            $values[] = (int) ($durasiPerKategori[$cat->id] ?? 0);
        }

        return [$labels, $values];
    }

    /**
     * Event lintas hari dipotong per hari, dan di-clamp ke range tahun ajaran.
     */
    private function calcActivityTotalMinutesInRange($act, ?string $minDate, ?string $maxDate): int
    {
        if (! $minDate || ! $maxDate) return 0;

        if (! $act->tanggal_mulai || ! $act->tanggal_selesai || ! $act->jam_mulai || ! $act->jam_selesai) {
            return 0;
        }

        $perDay = TimeMath::minutesDiff($act->jam_mulai, $act->jam_selesai);
        if ($perDay <= 0) return 0;

        // clamp tanggal aktivitas ke range tahun ajaran (tanpa CarbonPeriod)
        $start = max((string) $act->tanggal_mulai, $minDate);
        $end   = min((string) $act->tanggal_selesai, $maxDate);

        if ($end < $start) return 0;

        // hitung hari inclusive tanpa loop harian: diff days + 1
        $days = \Carbon\Carbon::parse($start)->diffInDays(\Carbon\Carbon::parse($end)) + 1;

        return $perDay * max(0, $days);
    }
}
