<?php

use App\Utils\Budget\BudgetAmount;

it('accumulates fractional amounts without rounding transactions or losing small amounts', function () {
    expect(BudgetAmount::sum([1e16, 0.125, -1e16]))->toBe(0.125)
        ->and(BudgetAmount::sum([0.1, 0.2, 0.3]))->toBe(0.6)
        ->and(BudgetAmount::sum([502879541.99978, 0.00022]))->toBe(502879542.0)
        ->and(BudgetAmount::sum([]))->toBe(0.0);
});

it('rejects missing or invalid monetary values', function ($value) {
    BudgetAmount::sum([$value]);
})->with([null, 'unknown', INF, NAN])->throws(DomainException::class);
