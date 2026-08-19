<?php

use App\Utils\ScheduleConflict\DayNameMapper;
use Carbon\Carbon;
use Tests\TestCase;

uses(TestCase::class);

test('DayNameMapper converts Carbon dates to Indonesian day names', function () {
    expect(DayNameMapper::indoFromCarbon(Carbon::parse('2026-08-17')))->toBe('Senin')
        ->and(DayNameMapper::indoFromCarbon(Carbon::parse('2026-08-18')))->toBe('Selasa')
        ->and(DayNameMapper::indoFromCarbon(Carbon::parse('2026-08-19')))->toBe('Rabu')
        ->and(DayNameMapper::indoFromCarbon(Carbon::parse('2026-08-20')))->toBe('Kamis')
        ->and(DayNameMapper::indoFromCarbon(Carbon::parse('2026-08-21')))->toBe('Jumat')
        ->and(DayNameMapper::indoFromCarbon(Carbon::parse('2026-08-22')))->toBe('Sabtu')
        ->and(DayNameMapper::indoFromCarbon(Carbon::parse('2026-08-23')))->toBe('Minggu');
});

test('DayNameMapper converts Indonesian day names to Carbon day of week integers', function () {
    expect(DayNameMapper::carbonDowFromIndo('Senin'))->toBe(Carbon::MONDAY)
        ->and(DayNameMapper::carbonDowFromIndo('Selasa'))->toBe(Carbon::TUESDAY)
        ->and(DayNameMapper::carbonDowFromIndo('Rabu'))->toBe(Carbon::WEDNESDAY)
        ->and(DayNameMapper::carbonDowFromIndo('Kamis'))->toBe(Carbon::THURSDAY)
        ->and(DayNameMapper::carbonDowFromIndo('Jumat'))->toBe(Carbon::FRIDAY)
        ->and(DayNameMapper::carbonDowFromIndo('Sabtu'))->toBe(Carbon::SATURDAY)
        ->and(DayNameMapper::carbonDowFromIndo('Minggu'))->toBe(Carbon::SUNDAY)
        ->and(DayNameMapper::carbonDowFromIndo('Unknown'))->toBe(Carbon::SUNDAY);
});

test('DayNameMapper identifies weekends correctly', function () {
    $saturday = Carbon::parse('2026-08-22');
    $sunday = Carbon::parse('2026-08-23');
    $monday = Carbon::parse('2026-08-24');
    $friday = Carbon::parse('2026-08-28');

    expect(DayNameMapper::isWeekend($saturday))->toBeTrue()
        ->and(DayNameMapper::isWeekend($sunday))->toBeTrue()
        ->and(DayNameMapper::isWeekend($monday))->toBeFalse()
        ->and(DayNameMapper::isWeekend($friday))->toBeFalse();
});
