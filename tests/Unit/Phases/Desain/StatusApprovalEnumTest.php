<?php

use App\Enums\StatusApproval;

test('StatusApproval enum has correct integer backing values', function () {
    expect(StatusApproval::PENDING->value)->toBe(0)
        ->and(StatusApproval::DIAPPROVE_KEPALA_UNIT->value)->toBe(1)
        ->and(StatusApproval::DIREJECT_KEPALA_UNIT->value)->toBe(2)
        ->and(StatusApproval::DIAJUKAN->value)->toBe(3)
        ->and(StatusApproval::DIAJUKAN_KE_PLH->value)->toBe(4)
        ->and(StatusApproval::DIREJECT_PLH->value)->toBe(5)
        ->and(StatusApproval::DIAPPROVE_PLH->value)->toBe(6);
});

test('StatusApproval provides human-readable labels', function () {
    expect(StatusApproval::PENDING->getLabel())->toBe('Pending')
        ->and(StatusApproval::DIAPPROVE_KEPALA_UNIT->getLabel())->toBe('Approved By Head Unit/Division')
        ->and(StatusApproval::DIREJECT_KEPALA_UNIT->getLabel())->toBe('Rejected By Head Unit/Division')
        ->and(StatusApproval::DIAJUKAN->getLabel())->toBe('Submitted')
        ->and(StatusApproval::DIAJUKAN_KE_PLH->getLabel())->toBe('Submitted to Executive Director')
        ->and(StatusApproval::DIREJECT_PLH->getLabel())->toBe('Rejected By Executive Director')
        ->and(StatusApproval::DIAPPROVE_PLH->getLabel())->toBe('Approved By Executive Director');
});

test('StatusApproval provides consistent badge colors', function () {
    expect(StatusApproval::PENDING->getColor())->toBe('gray')
        ->and(StatusApproval::DIAPPROVE_KEPALA_UNIT->getColor())->toBe('success')
        ->and(StatusApproval::DIAPPROVE_PLH->getColor())->toBe('success')
        ->and(StatusApproval::DIREJECT_KEPALA_UNIT->getColor())->toBe('danger')
        ->and(StatusApproval::DIREJECT_PLH->getColor())->toBe('danger')
        ->and(StatusApproval::DIAJUKAN->getColor())->toBe('info')
        ->and(StatusApproval::DIAJUKAN_KE_PLH->getColor())->toBe('info');
});

test('StatusApproval getOptions returns array keyed by integer values', function () {
    $options = StatusApproval::getOptions();

    expect($options)->toBeArray()
        ->and($options)->toHaveCount(7)
        ->and($options[0])->toBe('Pending')
        ->and($options[3])->toBe('Submitted')
        ->and($options[6])->toBe('Approved By Executive Director');
});

test('StatusApproval editable and non-editable buckets are mutually exclusive and exhaustive', function () {
    $editable = StatusApproval::showForEditable();
    $nonEditable = StatusApproval::hiddenForEditable();

    expect($editable)->toEqualCanonicalizing([
        StatusApproval::PENDING,
        StatusApproval::DIREJECT_KEPALA_UNIT,
        StatusApproval::DIREJECT_PLH,
    ]);

    expect($nonEditable)->toEqualCanonicalizing([
        StatusApproval::DIAJUKAN,
        StatusApproval::DIAPPROVE_KEPALA_UNIT,
        StatusApproval::DIAJUKAN_KE_PLH,
        StatusApproval::DIAPPROVE_PLH,
    ]);

    // No overlap
    $overlap = array_intersect(StatusApproval::values($editable), StatusApproval::values($nonEditable));
    expect($overlap)->toBeEmpty();

    // Together they form the entire set of cases
    $allCases = StatusApproval::cases();
    $combined = array_merge($editable, $nonEditable);
    expect($combined)->toHaveCount(count($allCases));
});

test('StatusApproval helper buckets classify approval and calculation status properly', function () {
    expect(StatusApproval::showInApprovalKepalaUnit())->toEqualCanonicalizing([
        StatusApproval::DIAPPROVE_KEPALA_UNIT,
        StatusApproval::DIAJUKAN,
    ]);

    expect(StatusApproval::showInApprovalPLH())->toEqualCanonicalizing([
        StatusApproval::DIREJECT_KEPALA_UNIT,
        StatusApproval::DIREJECT_PLH,
        StatusApproval::DIAPPROVE_KEPALA_UNIT,
        StatusApproval::DIAJUKAN,
    ]);

    expect(StatusApproval::canCalculateAnggaran())->toEqualCanonicalizing([
        StatusApproval::DIAJUKAN_KE_PLH,
        StatusApproval::DIAPPROVE_PLH,
        StatusApproval::DIAPPROVE_KEPALA_UNIT,
        StatusApproval::DIAJUKAN,
    ]);

    expect(StatusApproval::conflictBlockers())->toEqualCanonicalizing([
        StatusApproval::DIAJUKAN_KE_PLH,
        StatusApproval::DIAPPROVE_PLH,
        StatusApproval::DIAPPROVE_KEPALA_UNIT,
        StatusApproval::DIAJUKAN,
    ]);
});

test('StatusApproval values helper converts array of cases to integer values', function () {
    $cases = [
        StatusApproval::PENDING,
        StatusApproval::DIAJUKAN,
        StatusApproval::DIAPPROVE_PLH,
    ];

    expect(StatusApproval::values($cases))->toBe([0, 3, 6]);
});
