<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanKategori;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersSchema;
use Illuminate\Support\Facades\Auth;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class KegiatanPerKategoriPieChart extends ApexChartWidget
{
    use HasFiltersSchema;

    protected static ?string $chartId = 'kegiatanPerKategoriPieChart';
    protected static ?string $heading = 'Jumlah Program/Kegiatan per Kategori';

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

        [$minDate, $maxDate] = $this->getYearRange($orgId);

        // 1) Akademik Inti = Hari Efektif (hari)
        $hariEfektifRaw = \App\Models\PenjadwalanEfektif::query()
            ->where('id_unit', $orgId)
            ->distinct('tanggal_mulai')
            ->count('tanggal_mulai');

        // 2) Hari Libur (hari) dalam range tahun ajaran
        $holidayDays = $this->countHolidayDaysInRange($minDate, $maxDate);

        $hariEfektif = max(0, $hariEfektifRaw - $holidayDays);

        // 3) Count aktivitas per kategori (P2-P4) dalam range (overlap tanggal)
        $activityCounts = \App\Models\PenjadwalanAktivitas::query()
            ->whereHas('programKerja', fn($q) => $q->where('id_organization', $orgId))
            ->when($minDate && $maxDate, function ($q) use ($minDate, $maxDate) {
                $q->whereDate('tanggal_mulai', '<=', $maxDate)
                    ->whereDate('tanggal_selesai', '>=', $minDate);
            })
            ->get(['kategori'])
            ->groupBy('kategori')
            ->map(fn($g) => $g->count());

        // Urutan label seperti spreadsheet: Hari Libur + kategori master (Akademik Inti, Karakter, Minat, Support)
        $cats = \App\Models\PenjadwalanKategori::query()
            ->orderBy('priority')
            ->get(['id', 'name']);

        $labels = ['Hari Libur'];
        $series = [$holidayDays];

        foreach ($cats as $cat) {
            if ($cat->id === 'cat-1') {
                // Akademik Inti = hari efektif
                $labels[] = $cat->name;
                $series[] = (int) $hariEfektif;
                continue;
            }

            // Karakter / Minat / Support = count aktivitas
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


    private function getYearRange(int $orgId): array
    {
        // sumber range tahun ajaran = penjadwalan_efektif (tanggal_mulai)
        $range = \App\Models\PenjadwalanEfektif::query()
            ->where('id_unit', $orgId)
            ->selectRaw('MIN(tanggal_mulai) as min_date, MAX(tanggal_mulai) as max_date')
            ->first();

        return [
            $range?->min_date ? Carbon::parse($range->min_date)->toDateString() : null,
            $range?->max_date ? Carbon::parse($range->max_date)->toDateString() : null,
        ];
    }

    private function countHolidayDaysInRange(?string $minDate, ?string $maxDate): int
    {
        if (! $minDate || ! $maxDate) return 0;

        $min = Carbon::parse($minDate)->startOfDay();
        $max = Carbon::parse($maxDate)->startOfDay();

        $dates = collect();

        foreach ([\App\Models\PenjadwalanHariLibur::class, \App\Models\PenjadwalanHariPondasi::class] as $model) {
            $model::query()
                ->get(['start_date', 'end_date'])
                ->each(function ($row) use (&$dates, $min, $max) {
                    $start = Carbon::parse($row->start_date)->startOfDay();
                    $end   = Carbon::parse($row->end_date ?? $row->start_date)->startOfDay();

                    // clamp ke range tahun ajaran
                    if ($end->lt($min) || $start->gt($max)) return;
                    if ($start->lt($min)) $start = $min->copy();
                    if ($end->gt($max))   $end   = $max->copy();

                    $dates = $dates->merge(
                        collect(CarbonPeriod::create($start, $end))
                            ->map(fn($d) => $d->toDateString())
                    );
                });
        }

        return $dates->unique()->count();
    }
}
