<?php

use App\Utils\ScheduleConflict\OverlapEngine;
use App\Utils\ScheduleConflict\Slot;
use Carbon\Carbon;
use Tests\TestCase;

uses(TestCase::class);

test('OverlapEngine detects strictly overlapping slots', function () {
    $slotA = new Slot(
        startAt: Carbon::parse('2026-08-15 08:00:00'),
        endAt: Carbon::parse('2026-08-15 10:00:00'),
        sourceType: 'event'
    );

    $slotB = new Slot(
        startAt: Carbon::parse('2026-08-15 09:00:00'),
        endAt: Carbon::parse('2026-08-15 11:00:00'),
        sourceType: 'event'
    );

    expect(OverlapEngine::overlaps($slotA, $slotB))->toBeTrue()
        ->and(OverlapEngine::overlaps($slotB, $slotA))->toBeTrue();
});

test('OverlapEngine treats back-to-back adjacent slots as non-overlapping when buffer is zero', function () {
    $slotA = new Slot(
        startAt: Carbon::parse('2026-08-15 08:00:00'),
        endAt: Carbon::parse('2026-08-15 10:00:00'),
        sourceType: 'event'
    );

    $slotB = new Slot(
        startAt: Carbon::parse('2026-08-15 10:00:00'),
        endAt: Carbon::parse('2026-08-15 12:00:00'),
        sourceType: 'event'
    );

    expect(OverlapEngine::overlaps($slotA, $slotB, 0))->toBeFalse()
        ->and(OverlapEngine::overlaps($slotB, $slotA, 0))->toBeFalse();
});

test('OverlapEngine triggers overlap on adjacent slots when buffer minutes are added', function () {
    $slotA = new Slot(
        startAt: Carbon::parse('2026-08-15 08:00:00'),
        endAt: Carbon::parse('2026-08-15 10:00:00'),
        sourceType: 'event'
    );

    $slotB = new Slot(
        startAt: Carbon::parse('2026-08-15 10:15:00'),
        endAt: Carbon::parse('2026-08-15 12:00:00'),
        sourceType: 'event'
    );

    // 0 buffer -> no overlap (15 mins gap)
    expect(OverlapEngine::overlaps($slotA, $slotB, 0))->toBeFalse();

    // 30 mins buffer -> overlap!
    expect(OverlapEngine::overlaps($slotA, $slotB, 30))->toBeTrue();
});

test('OverlapEngine fmt helper formats datetime correctly', function () {
    $dt = Carbon::parse('2026-08-15 09:30:00');
    $formatted = OverlapEngine::fmt($dt);

    expect($formatted)->toContain('15')
        ->and($formatted)->toContain('2026')
        ->and($formatted)->toContain('09:30');
});
