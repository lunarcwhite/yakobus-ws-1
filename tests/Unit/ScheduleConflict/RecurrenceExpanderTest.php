<?php

use App\Utils\ScheduleConflict\RecurrenceExpander;
use App\Utils\ScheduleConflict\Slot;
use Carbon\Carbon;
use Tests\TestCase;

uses(TestCase::class);

test('RecurrenceExpander generates single continuous slot for frequency 0 (Sekali)', function () {
    $expander = new RecurrenceExpander();
    $payload = [
        'tanggal_mulai_kegiatan' => '2026-08-17',
        'tanggal_selesai_kegiatan' => '2026-08-17',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'frekuensi' => 0,
    ];

    $slots = $expander->expandEventSlotsFromPayload($payload);

    expect($slots)->toHaveCount(1)
        ->and($slots[0]->startAt->format('Y-m-d H:i:s'))->toBe('2026-08-17 08:00:00')
        ->and($slots[0]->endAt->format('Y-m-d H:i:s'))->toBe('2026-08-17 12:00:00')
        ->and($slots[0]->sourceType)->toBe('event');
});

test('RecurrenceExpander generates daily slots excluding weekends for frequency 1 without weekend flag', function () {
    $expander = new RecurrenceExpander();
    // 2026-08-17 (Mon) to 2026-08-23 (Sun) = 7 days total, 5 workdays (Mon-Fri)
    $payload = [
        'tanggal_mulai_kegiatan' => '2026-08-17',
        'tanggal_selesai_kegiatan' => '2026-08-23',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '10:00:00',
        'frekuensi' => 1,
        'pelaksanaan_termasuk_hari_weekend' => false,
    ];

    $slots = $expander->expandEventSlotsFromPayload($payload);

    expect($slots)->toHaveCount(5); // Mon, Tue, Wed, Thu, Fri
    foreach ($slots as $slot) {
        expect($slot->startAt->isWeekend())->toBeFalse();
    }
});

test('RecurrenceExpander generates weekly slots for frequency 2 matching start day of week', function () {
    $expander = new RecurrenceExpander();
    // 2026-08-17 (Monday) to 2026-08-31 (Monday) -> 3 Mondays (17th, 24th, 31st)
    $payload = [
        'tanggal_mulai_kegiatan' => '2026-08-17',
        'tanggal_selesai_kegiatan' => '2026-08-31',
        'jam_mulai' => '09:00:00',
        'jam_selesai' => '11:00:00',
        'frekuensi' => 2,
    ];

    $slots = $expander->expandEventSlotsFromPayload($payload);

    expect($slots)->toHaveCount(3)
        ->and($slots[0]->startAt->format('Y-m-d'))->toBe('2026-08-17')
        ->and($slots[1]->startAt->format('Y-m-d'))->toBe('2026-08-24')
        ->and($slots[2]->startAt->format('Y-m-d'))->toBe('2026-08-31');
});

test('RecurrenceExpander generates bi-weekly slots for frequency 4 based on configured days', function () {
    $expander = new RecurrenceExpander();
    // 2026-08-17 (Mon) to 2026-08-23 (Sun) with biweekly_days = ['Senin', 'Kamis']
    // Should produce 2 slots: 2026-08-17 (Mon) and 2026-08-20 (Thu)
    $payload = [
        'tanggal_mulai_kegiatan' => '2026-08-17',
        'tanggal_selesai_kegiatan' => '2026-08-23',
        'jam_mulai' => '13:00:00',
        'jam_selesai' => '15:00:00',
        'frekuensi' => 4,
        'biweekly_days' => ['Senin', 'Kamis'],
    ];

    $slots = $expander->expandEventSlotsFromPayload($payload);

    expect($slots)->toHaveCount(2)
        ->and($slots[0]->startAt->format('Y-m-d'))->toBe('2026-08-17')
        ->and($slots[1]->startAt->format('Y-m-d'))->toBe('2026-08-20');
});

test('RecurrenceExpander handles cross-midnight overnight schedules', function () {
    $expander = new RecurrenceExpander();
    $payload = [
        'tanggal_mulai_kegiatan' => '2026-08-17',
        'tanggal_selesai_kegiatan' => '2026-08-17',
        'jam_mulai' => '22:00:00',
        'jam_selesai' => '02:00:00', // Next day
        'frekuensi' => 0,
    ];

    $slots = $expander->expandEventSlotsFromPayload($payload);

    expect($slots)->toHaveCount(1)
        ->and($slots[0]->startAt->format('Y-m-d H:i:s'))->toBe('2026-08-17 22:00:00')
        ->and($slots[0]->endAt->format('Y-m-d H:i:s'))->toBe('2026-08-18 02:00:00');
});
