<?php

use App\Enums\StatusApprovalProposal;
use Tests\TestCase;

uses(TestCase::class);

test('StatusApprovalProposal enum has correct integer backing values', function () {
    expect(StatusApprovalProposal::DIAJUKAN->value)->toBe(0)
        ->and(StatusApprovalProposal::DIAPPROVE_FINANCE->value)->toBe(1)
        ->and(StatusApprovalProposal::DIAJUKAN_KE_FINANCE->value)->toBe(2)
        ->and(StatusApprovalProposal::DIREJECT_KEPALA_UNIT->value)->toBe(3)
        ->and(StatusApprovalProposal::DIREJECT_FINANCE->value)->toBe(4)
        ->and(StatusApprovalProposal::DIAJUKAN_KE_FINANCE_OLEH_UNIT->value)->toBe(5)
        ->and(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value)->toBe(6)
        ->and(StatusApprovalProposal::DIAPPROVE_UNIT->value)->toBe(7)
        ->and(StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR->value)->toBe(8)
        ->and(StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR->value)->toBe(9)
        ->and(StatusApprovalProposal::DIAJUKAN_KE_YAYASAN->value)->toBe(10)
        ->and(StatusApprovalProposal::DIREJECT_YAYASAN->value)->toBe(11)
        ->and(StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR->value)->toBe(12);
});

test('StatusApprovalProposal returns standard labels and colors', function () {
    expect(StatusApprovalProposal::DIAJUKAN->getLabel())->toBe('Submitted')
        ->and(StatusApprovalProposal::DIAJUKAN->getColor())->toBe('info')
        ->and(StatusApprovalProposal::DIAPPROVE_FINANCE->getLabel())->toBe('Approved by Finance')
        ->and(StatusApprovalProposal::DIAPPROVE_FINANCE->getColor())->toBe('success')
        ->and(StatusApprovalProposal::DIREJECT_KEPALA_UNIT->getLabel())->toBe('Rejected by Head of Unit')
        ->and(StatusApprovalProposal::DIREJECT_KEPALA_UNIT->getColor())->toBe('danger')
        ->and(StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR->getLabel())->toBe('Submitted to Executive Director')
        ->and(StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR->getColor())->toBe('info')
        ->and(StatusApprovalProposal::DIAJUKAN_KE_YAYASAN->getLabel())->toBe('Submitted to Foundation')
        ->and(StatusApprovalProposal::DIAJUKAN_KE_YAYASAN->getColor())->toBe('info');
});

test('StatusApprovalProposal static helper buckets return expected case sets', function () {
    // Pending Finance
    expect(StatusApprovalProposal::pendingFinance())->toEqualCanonicalizing([
        StatusApprovalProposal::DIAJUKAN_KE_FINANCE,
        StatusApprovalProposal::DIAJUKAN_KE_FINANCE_OLEH_UNIT,
    ]);

    // Pending ED
    expect(StatusApprovalProposal::pendingED())->toEqualCanonicalizing([
        StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
    ]);

    // Pending Yayasan
    expect(StatusApprovalProposal::pendingYayasan())->toEqualCanonicalizing([
        StatusApprovalProposal::DIAJUKAN_KE_YAYASAN,
    ]);

    // Rejected
    expect(StatusApprovalProposal::rejected())->toEqualCanonicalizing([
        StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
        StatusApprovalProposal::DIREJECT_FINANCE,
        StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR,
        StatusApprovalProposal::DIREJECT_YAYASAN,
    ]);

    // Approved or Advanced KU
    expect(StatusApprovalProposal::approvedOrAdvancedKU())->toEqualCanonicalizing([
        StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
        StatusApprovalProposal::DIAPPROVE_UNIT,
        StatusApprovalProposal::DIAPPROVE_FINANCE,
        StatusApprovalProposal::DIAJUKAN_KE_FINANCE,
        StatusApprovalProposal::DIAJUKAN_KE_FINANCE_OLEH_UNIT,
        StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
        StatusApprovalProposal::DIAJUKAN_KE_YAYASAN,
    ]);

    // Ready For Persiapan (Terminals that unlock preparation)
    expect(StatusApprovalProposal::readyForPersiapan())->toEqualCanonicalizing([
        StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
        StatusApprovalProposal::DIAPPROVE_UNIT,
        StatusApprovalProposal::DIAPPROVE_FINANCE,
    ]);
});

test('StatusApprovalProposal instance methods correctly identify statuses', function () {
    // isPendingFinance
    expect(StatusApprovalProposal::DIAJUKAN_KE_FINANCE->isPendingFinance())->toBeTrue()
        ->and(StatusApprovalProposal::DIAJUKAN_KE_FINANCE_OLEH_UNIT->isPendingFinance())->toBeTrue()
        ->and(StatusApprovalProposal::DIAJUKAN->isPendingFinance())->toBeFalse();

    // isRejected
    expect(StatusApprovalProposal::DIREJECT_KEPALA_UNIT->isRejected())->toBeTrue()
        ->and(StatusApprovalProposal::DIREJECT_FINANCE->isRejected())->toBeTrue()
        ->and(StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR->isRejected())->toBeTrue()
        ->and(StatusApprovalProposal::DIREJECT_YAYASAN->isRejected())->toBeTrue()
        ->and(StatusApprovalProposal::DIAPPROVE_FINANCE->isRejected())->toBeFalse();

    // isApprovedOrAdvancedKU
    expect(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->isApprovedOrAdvancedKU())->toBeTrue()
        ->and(StatusApprovalProposal::DIAJUKAN_KE_FINANCE->isApprovedOrAdvancedKU())->toBeTrue()
        ->and(StatusApprovalProposal::DIAJUKAN->isApprovedOrAdvancedKU())->toBeFalse()
        ->and(StatusApprovalProposal::DIREJECT_KEPALA_UNIT->isApprovedOrAdvancedKU())->toBeFalse();

    // isReadyForPersiapan
    expect(StatusApprovalProposal::DIAPPROVE_FINANCE->isReadyForPersiapan())->toBeTrue()
        ->and(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->isReadyForPersiapan())->toBeTrue()
        ->and(StatusApprovalProposal::DIAPPROVE_UNIT->isReadyForPersiapan())->toBeTrue()
        ->and(StatusApprovalProposal::DIAJUKAN_KE_FINANCE->isReadyForPersiapan())->toBeFalse()
        ->and(StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR->isReadyForPersiapan())->toBeFalse();
});

test('StatusApprovalProposal getOptions returns array keyed by integer values', function () {
    $options = StatusApprovalProposal::getOptions();

    expect($options)->toBeArray()
        ->and($options)->toHaveCount(13)
        ->and($options[0])->toBe('Submitted')
        ->and($options[1])->toBe('Approved by Finance')
        ->and($options[6])->toBe('Approved by Head of Unit');
});

test('StatusApprovalProposal values helper converts enum cases to array of integers', function () {
    $cases = [
        StatusApprovalProposal::DIAJUKAN,
        StatusApprovalProposal::DIAPPROVE_FINANCE,
        StatusApprovalProposal::DIREJECT_YAYASAN,
    ];

    expect(StatusApprovalProposal::values($cases))->toBe([0, 1, 11]);
});
