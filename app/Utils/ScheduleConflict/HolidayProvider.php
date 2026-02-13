<?php

namespace App\Utils\ScheduleConflict;

use App\Models\PenjadwalanHariLibur;
use Carbon\Carbon;

class HolidayProvider
{
    public function slotsBetween(Carbon $min, Carbon $max): array
    {
        $rows = PenjadwalanHariLibur::query()
            ->whereDate('start_date', '<=', $max->toDateString())
            ->whereDate('end_date', '>=', $min->toDateString())
            ->get();

        $slots = [];
        foreach ($rows as $r) {
            $startAt = Carbon::parse($r->start_date)->startOfDay();
            $endAt   = Carbon::parse($r->end_date)->endOfDay();

            $slots[] = new Slot(
                startAt: $startAt,
                endAt: $endAt,
                sourceType: 'holiday',
                sourceId: $r->id ?? null,
                participantJenjangId: null,
                meta: ['name' => $r->name, 'description' => $r->description],
            );
        }

        return $slots;
    }
}
