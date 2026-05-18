<?php

use App\Utils\Penjadwalan\JpCalculator;
use App\Models\ProgramKerja;

uses(Tests\TestCase::class);

test('it applies status approval filter correctly', function () {
    $calculator = new JpCalculator();
    
    // We can reflect into the private method
    $reflection = new ReflectionClass(JpCalculator::class);
    $method = $reflection->getMethod('applyStatusApprovalFilter');
    $method->setAccessible(true);
    
    // Test case 1: no status approval
    $query = ProgramKerja::query();
    $method->invoke($calculator, $query);
    expect($query->toSql())->not->toContain('status_approval');
    
    // Test case 2: single status approval value
    $calculator->setStatusApproval(1);
    $query = ProgramKerja::query();
    $method->invoke($calculator, $query);
    expect($query->toSql())->toContain('"status_approval" = ?');
    expect($query->getBindings())->toContain(1);
    
    // Test case 3: array of status approval values
    $calculator->setStatusApproval([1, 2]);
    $query = ProgramKerja::query();
    $method->invoke($calculator, $query);
    expect($query->toSql())->toContain('"status_approval" in (?, ?)');
    expect($query->getBindings())->toEqual([1, 2]);

    // Test case 4: comma-separated string
    $calculator->setStatusApproval('1,3,4');
    $query = ProgramKerja::query();
    $method->invoke($calculator, $query);
    expect($query->toSql())->toContain('"status_approval" in (?, ?, ?)');
    expect($query->getBindings())->toEqual([1, 3, 4]);
});
