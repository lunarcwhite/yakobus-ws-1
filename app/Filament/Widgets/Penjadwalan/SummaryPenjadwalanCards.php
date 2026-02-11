<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersSchema;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class SummaryPenjadwalanCards extends StatsOverviewWidget
{
    use HasFiltersSchema;

    protected function getColumns(): int
    {
        // 6 card = 3 kolom x 2 baris mirip gambar
        return 3;
    }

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
        // rerender stats
        $this->dispatch('$refresh');
    }

    protected function getStats(): array
    {
        $orgId = Auth::user()->id_organization;
        $kelasId = $this->filters['kelas_id'] ?? null;

        $kelas = $kelasId ? Kelas::query()->with('jamIstirahat')->find($kelasId) : null;

        if (! $kelas) {
            return [
                Stat::make('Target Minggu Efektif', '-'),
                Stat::make('Aktual Minggu Efektif', '-'),
                Stat::make('Total Target JP', '-'),
                Stat::make('Total Aktual JP', '-'),
                Stat::make('Target Waktu KBM (Menit)', '-'),
                Stat::make('Aktual Waktu KBM (Menit)', '-'),
            ];
        }

        // ===== Hari Efektif Sekolah (Tahap 1 kamu) =====
        $hariEfektifRaw = PenjadwalanEfektif::query()
            ->where('id_unit', $orgId)
            ->distinct('tanggal_mulai')
            ->count('tanggal_mulai');

        [$minDate, $maxDate] = $this->getYearRange($orgId);

        $holidayDays = $this->countHolidayDaysInRange($minDate, $maxDate);
        $hariEfektif = max(0, $hariEfektifRaw - $holidayDays);

        // ===== Target Minggu Efektif =====
        // spreadsheet kamu basisnya 5 hari / minggu
        $targetMinggu = $hariEfektif / 5;

        // ===== Target JP =====
        $targetJp = $targetMinggu * (int) ($kelas->jumlah_jp_per_minggu ?? 0);

        // ===== Aktual JP =====
        $durasiPerJp = max(1, (int) $kelas->durasi_per_jp);

        $istirahatMenit = 0;
        foreach ($kelas->jamIstirahat ?? [] as $ist) {
            $istirahatMenit += $this->minutesDiff($ist->jam_mulai, $ist->jam_selesai);
        }

        $durasiBelajar = $this->minutesDiff($kelas->jam_efektif_mulai_pembelajaran, $kelas->jam_efektif_selesai_pembelajaran);
        $belajarBersih = max(0, $durasiBelajar - $istirahatMenit);

        $jpPerHariBelajar = $belajarBersih / $durasiPerJp;
        $aktualJp = $hariEfektif * $jpPerHariBelajar;

        // ===== Aktual Minggu Efektif =====
        // sementara sama dulu (sesuai kesepakatan)
        $aktualMinggu = $hariEfektif / 5;

        // ===== Waktu KBM Menit =====
        $targetMenit = $targetJp * $durasiPerJp;
        $aktualMenit = $aktualJp * $durasiPerJp;

        return [
            Stat::make('Target Minggu Efektif', number_format($targetMinggu, 2, ',', '.')),
            Stat::make('Aktual Minggu Efektif', number_format($aktualMinggu, 2, ',', '.')),
            Stat::make('Total Target JP', number_format((float) $targetJp, 0, ',', '.')),
            Stat::make('Total Aktual JP', number_format((float) $aktualJp, 0, ',', '.')),
            Stat::make('Target Waktu KBM (Menit)', number_format((float) $targetMenit, 0, ',', '.')),
            Stat::make('Aktual Waktu KBM (Menit)', number_format((float) $aktualMenit, 0, ',', '.')),
        ];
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

        foreach ([PenjadwalanHariLibur::class, PenjadwalanHariPondasi::class] as $model) {
            $model::query()
                ->get(['start_date', 'end_date'])
                ->each(function ($row) use (&$dates, $min, $max) {
                    $start = Carbon::parse($row->start_date)->startOfDay();
                    $end   = Carbon::parse($row->end_date ?? $row->start_date)->startOfDay();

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

    private function minutesDiff(?string $mulai, ?string $selesai): int
    {
        if (! $mulai || ! $selesai) return 0;

        $m = Carbon::parse($mulai);
        $s = Carbon::parse($selesai);

        $diff = $m->diffInMinutes($s, false);
        return $diff > 0 ? $diff : 0;
    }
}
