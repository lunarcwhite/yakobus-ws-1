<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanKategori;
use App\Models\PenjadwalanEfektif;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersSchema;
use Illuminate\Support\Facades\Auth;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class DurasiKategoriBarChart extends ApexChartWidget
{
    use HasFiltersSchema;

    protected static ?string $chartId = 'durasiKategoriBarChart';
    protected static ?string $heading = 'Durasi Total Tiap Kategori (Menit)';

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

    protected function extraJsOptions(): ?RawJs
    {
        // format angka menit biar rapih (seperti spreadsheet)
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
        $orgId = Auth::user()->id_organization;
        $kelasId = $this->filters['kelas_id'] ?? null;
        $kelas = $kelasId ? Kelas::query()->with('jamIstirahat')->find($kelasId) : null;

        [$minDate, $maxDate] = $this->getYearRange($orgId);

        // hari efektif raw
        $hariEfektifRaw = PenjadwalanEfektif::query()
            ->where('id_unit', $orgId)
            ->distinct('tanggal_mulai')
            ->count('tanggal_mulai');

        // hari libur (hari)
        $holidayDays = $this->countHolidayDaysInRange($minDate, $maxDate);
        $hariEfektif = max(0, $hariEfektifRaw - $holidayDays);

        // durasi pembelajaran bersih per hari (menit) -> seperti sheet kamu (455)
        $durasiPembelajaranBersih = 0;
        if ($kelas) {
            $istirahatMenit = 0;
            foreach ($kelas->jamIstirahat ?? [] as $ist) {
                $istirahatMenit += $this->minutesDiff($ist->jam_mulai, $ist->jam_selesai);
            }

            $durasiBelajar = $this->minutesDiff($kelas->jam_efektif_mulai_pembelajaran, $kelas->jam_efektif_selesai_pembelajaran);
            $durasiPembelajaranBersih = max(0, $durasiBelajar - $istirahatMenit);
        }

        // 1) Seed durasi kategori: Hari Libur & Akademik Inti
        $durasiPerKategori = [
            'Hari Libur' => (int) ($holidayDays * $durasiPembelajaranBersih),
        ];

        // Akademik Inti (cat-1) = hari efektif * durasi pembelajaran bersih
        $durasiPerKategori['cat-1'] = (int) ($hariEfektif * $durasiPembelajaranBersih);

        // 2) tambah aktivitas kategori 2–4
        $activities = PenjadwalanAktivitas::query()
            ->whereHas('programKerja', fn($q) => $q->where('id_organization', $orgId))
            ->when($minDate && $maxDate, function ($q) use ($minDate, $maxDate) {
                $q->whereDate('tanggal_mulai', '<=', $maxDate)
                    ->whereDate('tanggal_selesai', '>=', $minDate);
            })
            ->get();

        foreach ($activities as $act) {
            $catId = (string) $act->kategori;
            if ($catId === 'cat-1') {
                // akademik inti sudah dihitung dari hari efektif (supaya sesuai sheet)
                continue;
            }

            $totalMenit = $this->calcActivityTotalMinutes($act);
            $durasiPerKategori[$catId] = ($durasiPerKategori[$catId] ?? 0) + $totalMenit;
        }

        // 3) susun labels & values: Hari Libur + master kategori (priority)
        $cats = PenjadwalanKategori::query()
            ->orderBy('priority')
            ->get(['id', 'name']);

        $labels = ['Hari Libur'];
        $values = [(int) ($durasiPerKategori['Hari Libur'] ?? 0)];

        foreach ($cats as $cat) {
            $labels[] = $cat->name;
            $values[] = (int) ($durasiPerKategori[$cat->id] ?? 0);
        }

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

    private function calcActivityTotalMinutes($act): int
    {
        if (! $act->tanggal_mulai || ! $act->tanggal_selesai || ! $act->jam_mulai || ! $act->jam_selesai) {
            return 0;
        }

        $startDate = Carbon::parse($act->tanggal_mulai)->startOfDay();
        $endDate   = Carbon::parse($act->tanggal_selesai)->startOfDay();

        $perDay = $this->minutesDiff($act->jam_mulai, $act->jam_selesai);
        if ($perDay <= 0) return 0;

        $days = 0;
        foreach (CarbonPeriod::create($startDate, $endDate) as $d) {
            $days++;
        }

        return $perDay * $days;
    }

    private function minutesDiff(string $mulai, string $selesai): int
    {
        $m = Carbon::parse($mulai);
        $s = Carbon::parse($selesai);

        $diff = $m->diffInMinutes($s, false);
        return $diff > 0 ? $diff : 0;
    }

    private function getYearRange(int $orgId): array
    {
        $range = PenjadwalanEfektif::query()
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
