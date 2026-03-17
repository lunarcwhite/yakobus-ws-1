<?php

namespace App\Utils\Penjadwalan;

use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class AcademicCalendar
{
    public function getYearRange(int $idKelas): array
    {
        $range = PenjadwalanEfektif::query()
            ->where('id_kelas', $idKelas)
            ->whereHas('penjadwalanEfektifKelas', fn($q) => $q->where('status', 1))
            ->selectRaw('MIN(tanggal_mulai) as min_date, MAX(tanggal_mulai) as max_date')
            ->first();

        return [
            $range?->min_date ? Carbon::parse($range->min_date)->toDateString() : null,
            $range?->max_date ? Carbon::parse($range->max_date)->toDateString() : null,
        ];
    }

    /**
     * Set tanggal efektif unik (distinct tanggal_mulai) untuk org dalam range.
     * return: ['YYYY-MM-DD' => true]
     */
    public function buildEfektifDateSet(int $idKelas, ?string $minDate, ?string $maxDate): array
    {
        if (! $minDate || ! $maxDate) return [];

        return PenjadwalanEfektif::query()
            ->where('id_kelas', $idKelas)
            ->whereHas('penjadwalanEfektifKelas', fn($q) => $q->where('status', 1))
            ->whereBetween('tanggal_mulai', [$minDate, $maxDate])
            ->distinct()
            ->pluck('tanggal_mulai')
            ->mapWithKeys(fn($d) => [$d => true])
            ->all();
    }

    /**
     * Build set libur unik dalam range, DISCOPE oleh tanggal efektif (PenjadwalanEfektif).
     * return: ['YYYY-MM-DD' => true]
     */
    public function buildHolidaySet(int $idKelas, ?string $minDate, ?string $maxDate): array
    {
        if (! $minDate || ! $maxDate) return [];

        $min = Carbon::parse($minDate)->startOfDay();
        $max = Carbon::parse($maxDate)->startOfDay();

        $efektifSet = $this->buildEfektifDateSet($idKelas, $minDate, $maxDate);
        if (empty($efektifSet)) return [];

        $set = [];

        foreach ([PenjadwalanHariLibur::class, PenjadwalanHariPondasi::class] as $model) {
            $model::query()
                ->get(['start_date', 'end_date'])
                ->each(function ($row) use (&$set, $min, $max, $efektifSet) {
                    $start = Carbon::parse($row->start_date)->startOfDay();
                    $end   = Carbon::parse($row->end_date ?? $row->start_date)->startOfDay();

                    // di luar range → skip
                    if ($end->lt($min) || $start->gt($max)) return;

                    // clamp
                    if ($start->lt($min)) $start = $min->copy();
                    if ($end->gt($max))   $end   = $max->copy();

                    foreach (CarbonPeriod::create($start, $end) as $d) {
                        $date = $d->toDateString();

                        // scope utama: hanya tanggal yang ada di PenjadwalanEfektif org ini
                        if (! isset($efektifSet[$date])) continue;

                        $set[$date] = true;
                    }
                });
        }

        return $set;
    }

    public function countHolidayDays(int $idKelas, ?string $minDate, ?string $maxDate): int
    {
        return count($this->buildHolidaySet($idKelas, $minDate, $maxDate));
    }

    public function countNationalHolidayDays(int $idKelas, ?string $minDate, ?string $maxDate): int
    {
        return $this->countHolidayDaysByModels($idKelas, $minDate, $maxDate, [PenjadwalanHariLibur::class]);
    }

    public function countFoundationHolidayDays(int $idKelas, ?string $minDate, ?string $maxDate): int
    {
        return $this->countHolidayDaysByModels($idKelas, $minDate, $maxDate, [PenjadwalanHariPondasi::class]);
    }

    /**
     * Internal: hitung unique holiday days (by model) dalam range,
     * DISCOPE oleh tanggal efektif.
     *
     * @param array<class-string> $models
     */
    private function countHolidayDaysByModels(int $idKelas, ?string $minDate, ?string $maxDate, array $models): int
    {
        if (! $minDate || ! $maxDate) return 0;

        $min = Carbon::parse($minDate)->startOfDay();
        $max = Carbon::parse($maxDate)->startOfDay();

        $efektifSet = $this->buildEfektifDateSet($idKelas, $minDate, $maxDate);
        if (empty($efektifSet)) return 0;

        $set = [];

        foreach ($models as $model) {
            $model::query()
                ->get(['start_date', 'end_date'])
                ->each(function ($row) use (&$set, $min, $max, $efektifSet) {
                    $start = Carbon::parse($row->start_date)->startOfDay();
                    $end   = Carbon::parse($row->end_date ?? $row->start_date)->startOfDay();

                    if ($end->lt($min) || $start->gt($max)) return;

                    if ($start->lt($min)) $start = $min->copy();
                    if ($end->gt($max))   $end   = $max->copy();

                    foreach (CarbonPeriod::create($start, $end) as $d) {
                        $date = $d->toDateString();

                        if (! isset($efektifSet[$date])) continue;

                        $set[$date] = true;
                    }
                });
        }

        return count($set);
    }
}
