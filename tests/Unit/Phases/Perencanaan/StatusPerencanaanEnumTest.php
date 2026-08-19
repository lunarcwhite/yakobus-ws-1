<?php

use App\Enums\StatusPerencanaan;
use Tests\TestCase;

uses(TestCase::class);

test('StatusPerencanaan enum has correct integer backing values', function () {
    expect(StatusPerencanaan::SUBMITTED->value)->toBe(1)
        ->and(StatusPerencanaan::APPROVED->value)->toBe(2)
        ->and(StatusPerencanaan::REJECTED->value)->toBe(3);
});

test('StatusPerencanaan provides correct labels and colors', function () {
    expect(StatusPerencanaan::SUBMITTED->getLabel())->toBe('Submitted')
        ->and(StatusPerencanaan::SUBMITTED->getColor())->toBe('info')
        ->and(StatusPerencanaan::APPROVED->getLabel())->toBe('Approved')
        ->and(StatusPerencanaan::APPROVED->getColor())->toBe('success')
        ->and(StatusPerencanaan::REJECTED->getLabel())->toBe('Rejected')
        ->and(StatusPerencanaan::REJECTED->getColor())->toBe('danger');
});

test('StatusPerencanaan getOptions returns array keyed by integer values', function () {
    $options = StatusPerencanaan::getOptions();

    expect($options)->toBeArray()
        ->and($options)->toHaveCount(3)
        ->and($options[1])->toBe('Submitted')
        ->and($options[2])->toBe('Approved')
        ->and($options[3])->toBe('Rejected');
});
