<?php

use App\Enums\JenisPengembalian;
use Tests\TestCase;

uses(TestCase::class);

test('JenisPengembalian enum has correct integer backing values', function () {
    expect(JenisPengembalian::CASH->value)->toBe(1)
        ->and(JenisPengembalian::TRANSFER->value)->toBe(2);
});

test('JenisPengembalian returns standard labels and colors', function () {
    expect(JenisPengembalian::CASH->getLabel())->toBe('Cash')
        ->and(JenisPengembalian::CASH->getColor())->toBe('success')
        ->and(JenisPengembalian::TRANSFER->getLabel())->toBe('Transfer')
        ->and(JenisPengembalian::TRANSFER->getColor())->toBe('info');
});

test('JenisPengembalian getOptions returns array keyed by integer values', function () {
    $options = JenisPengembalian::getOptions();

    expect($options)->toBeArray()
        ->and($options)->toHaveKeys([1, 2])
        ->and($options[1])->toBe('Cash')
        ->and($options[2])->toBe('Transfer');
});
