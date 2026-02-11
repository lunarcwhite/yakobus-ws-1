<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanKategori;
use App\Traits\HasKelasFilter;
use App\Traits\UpdatesChartOnFilterChange;
use App\Utils\AcademicCalendar;
use App\Utils\JpCalculator;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersSchema;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class KegiatanPerKategoriPieChart extends ApexChartWidget
{
    use HasFiltersSchema;
    use HasKelasFilter;
    use UpdatesChartOnFilterChange;

    protected static ?string $chartId = 'kegiatanPerKategoriPieChart';
    protected static ?string $heading = 'Jumlah Program/Kegiatan per Kategori';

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

        $kelas = $this->getSelectedKelas(with: []); // tidak butuh jamIstirahat di chart ini
        $jenjangId = $kelas?->id_jenjang;

        // ✅ range & holidayDays dari AcademicCalendar
        $calendar = app(AcademicCalendar::class);
        [$minDate, $maxDate] = $calendar->getYearRange($orgId);
        $holidayDays = $calendar->countHolidayDays($minDate, $maxDate);

        // ✅ hari efektif dari JpCalculator (konsisten Tahap 1–2)
        $jp = app(JpCalculator::class)->calcAll($orgId, $kelas);
        $hariEfektif = (int) ($jp['kalkulasi']['hari_efektif'] ?? 0);

        // Count aktivitas per kategori (P2-P4) dalam range (overlap tanggal)
        $activityCounts = PenjadwalanAktivitas::query()
            ->whereHas('programKerja', fn($q) => $q->where('id_organization', $orgId))
            ->when($jenjangId, function ($q) use ($jenjangId) {
                $q->whereHas('programKerja.sasaranPeserta', fn($qq) => $qq->where('id_jenjang', $jenjangId));
            })
            ->when($minDate && $maxDate, function ($q) use ($minDate, $maxDate) {
                $q->whereDate('tanggal_mulai', '<=', $maxDate)
                    ->whereDate('tanggal_selesai', '>=', $minDate);
            })
            ->get()
            ->groupBy('kategori')
            ->map(fn($g) => $g->count());

        // Urutan label seperti spreadsheet: Hari Libur + kategori master (priority)
        $cats = PenjadwalanKategori::query()
            ->orderBy('priority')
            ->get(['id', 'name']);

        $labels = ['Hari Libur'];
        $series = [(int) $holidayDays];

        foreach ($cats as $cat) {
            if ($cat->id === 'cat-1') {
                // Akademik Inti = hari efektif (sesuai logika awal kamu)
                $labels[] = $cat->name;
                $series[] = (int) $hariEfektif;
                continue;
            }

            $labels[] = $cat->name;
            $series[] = (int) ($activityCounts[$cat->id] ?? 0);
        }

        return [
            'chart' => ['type' => 'pie', 'height' => 360],
            'labels' => $labels,
            'series' => $series,
            'legend' => ['position' => 'bottom'],
        ];
    }
}
