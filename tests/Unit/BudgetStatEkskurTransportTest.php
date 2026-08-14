<?php

use App\Utils\Budget\BudgetStat;
use Tests\TestCase;

uses(TestCase::class);

test('getUnitHierarchyRank assigns correct rank for school levels', function () {
    // TK & Daycare = 1 (paling adik)
    expect(BudgetStat::getUnitHierarchyRank(1, 'TK'))->toBe(1)
        ->and(BudgetStat::getUnitHierarchyRank(5, 'DC'))->toBe(1)
        ->and(BudgetStat::getUnitHierarchyRank(null, 'Daycare'))->toBe(1)
        ->and(BudgetStat::getUnitHierarchyRank(null, 'tk'))->toBe(1);

    // SD = 2
    expect(BudgetStat::getUnitHierarchyRank(2, 'SD'))->toBe(2)
        ->and(BudgetStat::getUnitHierarchyRank(null, 'sd'))->toBe(2);

    // SMP = 3
    expect(BudgetStat::getUnitHierarchyRank(3, 'SMP'))->toBe(3)
        ->and(BudgetStat::getUnitHierarchyRank(null, 'smp'))->toBe(3);

    // SMA = 4 (paling kakak)
    expect(BudgetStat::getUnitHierarchyRank(4, 'SMA'))->toBe(4)
        ->and(BudgetStat::getUnitHierarchyRank(null, 'sma'))->toBe(4);

    // Fallback = 99
    expect(BudgetStat::getUnitHierarchyRank(99, 'Yayasan'))->toBe(99);
});

test('unit ranking correctly identifies adik unit for transport allocation', function () {
    $rankTK = BudgetStat::getUnitHierarchyRank(1, 'TK');
    $rankSD = BudgetStat::getUnitHierarchyRank(2, 'SD');
    $rankSMP = BudgetStat::getUnitHierarchyRank(3, 'SMP');
    $rankSMA = BudgetStat::getUnitHierarchyRank(4, 'SMA');

    // TK is adik of SD, SMP, SMA
    expect($rankTK)->toBeLessThan($rankSD)
        ->and($rankTK)->toBeLessThan($rankSMP)
        ->and($rankTK)->toBeLessThan($rankSMA);

    // SD is adik of SMP, SMA
    expect($rankSD)->toBeLessThan($rankSMP)
        ->and($rankSD)->toBeLessThan($rankSMA);

    // SMP is adik of SMA
    expect($rankSMP)->toBeLessThan($rankSMA);
});
