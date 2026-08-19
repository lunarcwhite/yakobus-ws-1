<?php

use App\Models\PengajuanPencairanAnggaran;
use App\Utils\Budget\LpjBudgetHelper;
use Tests\TestCase;

uses(TestCase::class);

test('LpjBudgetHelper constants are defined correctly according to specification', function () {
    expect(LpjBudgetHelper::JENIS_TRANSFER)->toEqualCanonicalizing(['Transfer Langsung', 'Transfer PIC'])
        ->and(LpjBudgetHelper::JENIS_CASH)->toBe('Cash')
        ->and(LpjBudgetHelper::SUMBER_LPJ)->toBe('lpj')
        ->and(LpjBudgetHelper::SUMBER_PENCAIRAN)->toBe('pencairan');
});

test('calculateSisaPencairanBelumDiambilPerPencairan returns full total when no funds taken or returned', function () {
    $pencairan = Mockery::mock(PengajuanPencairanAnggaran::class)->makePartial();
    $pencairan->total_pencairan = 5000000;

    $diambilRelation = Mockery::mock();
    $diambilRelation->shouldReceive('sum')->with('jumlah_anggaran_yang_diambil')->andReturn(0);
    $pencairan->shouldReceive('pengajuanAnggaranDiambil')->andReturn($diambilRelation);

    $cashInRelation = Mockery::mock();
    $cashInRelation->shouldReceive('sum')->with('jumlah_yang_dikembalikan')->andReturn(0);
    $pencairan->shouldReceive('pengembalianCashIns')->andReturn($cashInRelation);

    $sisa = LpjBudgetHelper::calculateSisaPencairanBelumDiambilPerPencairan($pencairan);
    expect($sisa)->toBe(5000000.0);
});

test('calculateSisaPencairanBelumDiambilPerPencairan calculates remaining balance after partial disbursement and cash in return', function () {
    $pencairan = Mockery::mock(PengajuanPencairanAnggaran::class)->makePartial();
    $pencairan->total_pencairan = 10000000; // 10M total

    // PIC has taken 4M
    $diambilRelation = Mockery::mock();
    $diambilRelation->shouldReceive('sum')->with('jumlah_anggaran_yang_diambil')->andReturn(4000000);
    $pencairan->shouldReceive('pengajuanAnggaranDiambil')->andReturn($diambilRelation);

    // PIC returned 1M via Cash In
    $cashInRelation = Mockery::mock();
    $cashInRelation->shouldReceive('sum')->with('jumlah_yang_dikembalikan')->andReturn(1000000);
    $pencairan->shouldReceive('pengembalianCashIns')->andReturn($cashInRelation);

    // Sisa = 10M - 4M - 1M = 5M
    $sisa = LpjBudgetHelper::calculateSisaPencairanBelumDiambilPerPencairan($pencairan);
    expect($sisa)->toBe(5000000.0);
});

test('calculateSisaPencairanBelumDiambilPerPencairan is guarded by non-negative minimum', function () {
    $pencairan = Mockery::mock(PengajuanPencairanAnggaran::class)->makePartial();
    $pencairan->total_pencairan = 2000000;

    $diambilRelation = Mockery::mock();
    $diambilRelation->shouldReceive('sum')->with('jumlah_anggaran_yang_diambil')->andReturn(2000000);
    $pencairan->shouldReceive('pengajuanAnggaranDiambil')->andReturn($diambilRelation);

    $cashInRelation = Mockery::mock();
    $cashInRelation->shouldReceive('sum')->with('jumlah_yang_dikembalikan')->andReturn(500000);
    $pencairan->shouldReceive('pengembalianCashIns')->andReturn($cashInRelation);

    // 2M - 2M - 0.5M = -0.5M -> guarded to 0.0
    $sisa = LpjBudgetHelper::calculateSisaPencairanBelumDiambilPerPencairan($pencairan);
    expect($sisa)->toBe(0.0);
});
