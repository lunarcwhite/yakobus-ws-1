<?php

namespace App\Utils\ScheduleConflict;

use Carbon\Carbon;

class DayNameMapper
{
    /**
     * Carbon: 0=Sunday..6=Saturday
     */
    public static function indoFromCarbon(Carbon $date): string
    {
        return match ($date->dayOfWeek) {
            Carbon::MONDAY    => 'Senin',
            Carbon::TUESDAY   => 'Selasa',
            Carbon::WEDNESDAY => 'Rabu',
            Carbon::THURSDAY  => 'Kamis',
            Carbon::FRIDAY    => 'Jumat',
            Carbon::SATURDAY  => 'Sabtu',
            default           => 'Minggu',
        };
    }

    public static function carbonDowFromIndo(string $indo): int
    {
        return match ($indo) {
            'Senin'  => Carbon::MONDAY,
            'Selasa' => Carbon::TUESDAY,
            'Rabu'   => Carbon::WEDNESDAY,
            'Kamis'  => Carbon::THURSDAY,
            'Jumat'  => Carbon::FRIDAY,
            'Sabtu'  => Carbon::SATURDAY,
            default  => Carbon::SUNDAY,
        };
    }

    public static function isWeekend(Carbon $date): bool
    {
        return in_array($date->dayOfWeek, [Carbon::SATURDAY, Carbon::SUNDAY], true);
    }
}
