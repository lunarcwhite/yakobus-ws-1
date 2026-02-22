<?php

namespace App\Utils\Penjadwalan;

use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class AcademicCalendar
{
    /**
     * Range tahun ajaran dari penjadwalan_efektif (min/max tanggal_mulai).
     * return: [minDate|null, maxDate|null] dalam format Y-m-d
     */
    public function getYearRange(int $orgId): array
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

    /**
     * Set tanggal libur unik (nasional + pondasi) dalam range tahun ajaran.
     * return: associative array ['YYYY-MM-DD' => true]
     */
    public function buildHolidaySet(?string $minDate, ?string $maxDate): array
    {
        if (! $minDate || ! $maxDate) return [];

        $min = Carbon::parse($minDate)->startOfDay();
        $max = Carbon::parse($maxDate)->startOfDay();

        $set = [];

        foreach ([PenjadwalanHariLibur::class, PenjadwalanHariPondasi::class] as $model) {
            $model::query()
                ->get(['start_date', 'end_date'])
                ->each(function ($row) use (&$set, $min, $max) {
                    $start = Carbon::parse($row->start_date)->startOfDay();
                    $end   = Carbon::parse($row->end_date ?? $row->start_date)->startOfDay();

                    // di luar range → skip
                    if ($end->lt($min) || $start->gt($max)) return;

                    // clamp
                    if ($start->lt($min)) $start = $min->copy();
                    if ($end->gt($max))   $end   = $max->copy();

                    foreach (CarbonPeriod::create($start, $end) as $d) {
                        $set[$d->toDateString()] = true;
                    }
                });
        }

        return $set;
    }

    public function countHolidayDays(?string $minDate, ?string $maxDate): int
    {
        return count($this->buildHolidaySet($minDate, $maxDate));
    }


    public function countNationalHolidayDays(?string $minDate, ?string $maxDate): int
    {
        return $this->countHolidayDaysByModels($minDate, $maxDate, [PenjadwalanHariLibur::class]);
    }

    public function countFoundationHolidayDays(?string $minDate, ?string $maxDate): int
    {
        return $this->countHolidayDaysByModels($minDate, $maxDate, [PenjadwalanHariPondasi::class]);
    }

    /**
     * Internal: hitung unique holiday days dalam range untuk model tertentu.
     *
     * @param array<class-string> $models
     */
    private function countHolidayDaysByModels(?string $minDate, ?string $maxDate, array $models): int
    {
        if (! $minDate || ! $maxDate) return 0;

        $min = Carbon::parse($minDate)->startOfDay();
        $max = Carbon::parse($maxDate)->startOfDay();

        $set = [];

        foreach ($models as $model) {
            $model::query()
                ->get(['start_date', 'end_date'])
                ->each(function ($row) use (&$set, $min, $max) {
                    $start = Carbon::parse($row->start_date)->startOfDay();
                    $end   = Carbon::parse($row->end_date ?? $row->start_date)->startOfDay();

                    if ($end->lt($min) || $start->gt($max)) return;

                    if ($start->lt($min)) $start = $min->copy();
                    if ($end->gt($max))   $end   = $max->copy();

                    foreach (CarbonPeriod::create($start, $end) as $d) {
                        $set[$d->toDateString()] = true;
                    }
                });
        }

        return count($set);
    }
}
