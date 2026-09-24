<?php

use App\Enums\StatusApprovalPencairanAnggaran;
use Tests\TestCase;

uses(TestCase::class);

test('StatusApprovalPencairanAnggaran enum has correct integer backing values', function () {
    expect(StatusApprovalPencairanAnggaran::PENDING->value)->toBe(0)
        ->and(StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE->value)->toBe(1)
        ->and(StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value)->toBe(2)
        ->and(StatusApprovalPencairanAnggaran::DIREJECT_FINANCE->value)->toBe(3);
});

test('StatusApprovalPencairanAnggaran returns standard labels and colors', function () {
    expect(StatusApprovalPencairanAnggaran::PENDING->getLabel())->toBe('Draft')
        ->and(StatusApprovalPencairanAnggaran::PENDING->getColor())->toBe('gray')
        ->and(StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE->getLabel())->toBe('Submitted to Finance')
        ->and(StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE->getColor())->toBe('info')
        ->and(StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->getLabel())->toBe('Approved by Finance')
        ->and(StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->getColor())->toBe('success')
        ->and(StatusApprovalPencairanAnggaran::DIREJECT_FINANCE->getLabel())->toBe('Rejected by Finance')
        ->and(StatusApprovalPencairanAnggaran::DIREJECT_FINANCE->getColor())->toBe('danger');
});

test('StatusApprovalPencairanAnggaran canEdit defines editable states', function () {
    expect(StatusApprovalPencairanAnggaran::canEdit())->toEqualCanonicalizing([
        StatusApprovalPencairanAnggaran::PENDING,
        StatusApprovalPencairanAnggaran::DIREJECT_FINANCE,
    ]);

    // Instance check via isCanEdit
    expect(StatusApprovalPencairanAnggaran::PENDING->isCanEdit())->toBeTrue()
        ->and(StatusApprovalPencairanAnggaran::DIREJECT_FINANCE->isCanEdit())->toBeTrue()
        ->and(StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE->isCanEdit())->toBeFalse()
        ->and(StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->isCanEdit())->toBeFalse();
});

test('StatusApprovalPencairanAnggaran getOptions and values helper return mapped collections', function () {
    $options = StatusApprovalPencairanAnggaran::getOptions();
    expect($options)->toBeArray()
        ->and($options)->toHaveKeys([0, 1, 2, 3])
        ->and($options[0])->toBe('Draft')
        ->and($options[2])->toBe('Approved by Finance');

    $values = StatusApprovalPencairanAnggaran::values([
        StatusApprovalPencairanAnggaran::PENDING,
        StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
    ]);
    expect($values)->toEqualCanonicalizing([0, 2]);
});

test('StatusApprovalPencairanAnggaran getBatasWaktuSubmit calculates working day gates', function () {
    // Transfer methods require at least 1 working day regardless of amount
    expect(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit('Transfer Langsung'))->toBe(1)
        ->and(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit('Transfer Langsung', 50000000))->toBe(1)
        ->and(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit('Transfer PIC'))->toBe(1)
        ->and(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit('Transfer PIC', 15000000))->toBe(1);

    // Cash and default <= 1 juta require 3 working days
    expect(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit('Cash'))->toBe(3)
        ->and(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit('Cash', 0))->toBe(3)
        ->and(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit('Cash', 500000))->toBe(3)
        ->and(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit('Cash', 1000000))->toBe(3)
        ->and(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit(null))->toBe(3)
        ->and(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit('Lainnya', 750000))->toBe(3);

    // Cash > 1 juta requires 7 working days
    expect(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit('Cash', 1000001))->toBe(7)
        ->and(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit('Cash', 2500000))->toBe(7)
        ->and(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit('Cash', 10000000))->toBe(7);

    // Test with PengajuanPencairanAnggaran model instances
    $cashSmall = new \App\Models\PengajuanPencairanAnggaran([
        'jenis_pencairan_anggaran' => 'Cash',
        'total_pencairan' => 900000,
    ]);
    expect(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit($cashSmall))->toBe(3);

    $cashExact1M = new \App\Models\PengajuanPencairanAnggaran([
        'jenis_pencairan_anggaran' => 'Cash',
        'total_pencairan' => 1000000,
    ]);
    expect(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit($cashExact1M))->toBe(3);

    $cashLarge = new \App\Models\PengajuanPencairanAnggaran([
        'jenis_pencairan_anggaran' => 'Cash',
        'total_pencairan' => 3500000,
    ]);
    expect(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit($cashLarge))->toBe(7);

    $transferLarge = new \App\Models\PengajuanPencairanAnggaran([
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'total_pencairan' => 50000000,
    ]);
    expect(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit($transferLarge))->toBe(1);
});
