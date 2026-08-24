<?php

use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Event\ApprovalDeadlineHelper;
use Carbon\Carbon;
use Tests\TestCase;

uses(TestCase::class);

test('ApprovalDeadlineHelper calculateDeadline adds workdays correctly skipping weekends', function () {
    // Start on Monday 2026-08-17 + 3 working days (Tue 18, Wed 19, Thu 20)
    $deadline = ApprovalDeadlineHelper::calculateDeadline('2026-08-17', 3, []);

    expect($deadline->format('Y-m-d H:i:s'))->toBe('2026-08-20 23:59:59');

    // Start on Thursday 2026-08-20 + 3 working days (Fri 21, [Sat-Sun skip], Mon 24, Tue 25)
    $deadlineOverWeekend = ApprovalDeadlineHelper::calculateDeadline('2026-08-20', 3, []);

    expect($deadlineOverWeekend->format('Y-m-d H:i:s'))->toBe('2026-08-25 23:59:59');
});

test('ApprovalDeadlineHelper calculateDeadline skips specified national holidays', function () {
    // Start on Monday 2026-08-17 + 3 working days with Wed 2026-08-19 as holiday
    // Tue 18 (+1), Wed 19 (holiday skipped), Thu 20 (+2), Fri 21 (+3)
    $holidays = ['2026-08-19'];
    $deadlineWithHoliday = ApprovalDeadlineHelper::calculateDeadline('2026-08-17', 3, $holidays);

    expect($deadlineWithHoliday->format('Y-m-d H:i:s'))->toBe('2026-08-21 23:59:59');
});

test('ApprovalDeadlineHelper getRemainingDaysColor classifies status badges correctly', function () {
    $record = new TanggalFrekuensiPelaksanaanProject();
    $record->status_approved = 3; // Rejected

    // 1. Rejected status -> danger
    $colorRejected = ApprovalDeadlineHelper::getRemainingDaysColor('2026-08-17', $record, 5, 3, fn($r) => false);
    expect($colorRejected)->toBe('danger');

    // 2. Approved callback -> success
    $record->status_approved = 2; // Approved
    $colorApproved = ApprovalDeadlineHelper::getRemainingDaysColor('2026-08-17', $record, 5, 3, fn($r) => true);
    expect($colorApproved)->toBe('success');

    // 3. Empty date state -> gray
    $colorEmpty = ApprovalDeadlineHelper::getRemainingDaysColor(null, $record, 5, 3, fn($r) => false);
    expect($colorEmpty)->toBe('gray');
});
