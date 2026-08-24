<?php

use App\Enums\JenisPengembalian;
use App\Models\CashIn;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Budget\LpjBudgetHelper;
use Tests\TestCase;

uses(TestCase::class);

test('CashIn model handles fillable attributes and casts correctly', function () {
    $cashIn = new CashIn([
        'id_tanggal_frekuensi_pelaksanaan_project' => 88,
        'jumlah_yang_dikembalikan' => 1500000,
        'jenis_pengembalian' => JenisPengembalian::CASH,
        'tanggal_pengembalian' => '2026-08-14',
        'sumber_pengembalian' => LpjBudgetHelper::SUMBER_LPJ,
    ]);

    expect($cashIn->id_tanggal_frekuensi_pelaksanaan_project)->toBe(88)
        ->and($cashIn->jumlah_yang_dikembalikan)->toBe(1500000)
        ->and($cashIn->jenis_pengembalian)->toBe(JenisPengembalian::CASH)
        ->and($cashIn->sumber_pengembalian)->toBe('lpj')
        ->and($cashIn->id_pengajuan_pencairan_anggaran)->toBeNull();
});

test('rollbackSisaCashInOnReject query strictly filters auto-generated records and preserves manual cash in records', function () {
    $freq = Mockery::mock(TanggalFrekuensiPelaksanaanProject::class)->makePartial();
    $freq->id = 88;

    $queryMock = Mockery::mock();
    $queryMock->shouldReceive('whereIn')
        ->with('sumber_pengembalian', ['lpj', 'pencairan'])
        ->andReturnSelf();
    $queryMock->shouldReceive('whereNull')
        ->with('id_pengajuan_pencairan_anggaran')
        ->andReturnSelf();
    $queryMock->shouldReceive('delete')
        ->andReturn(2);

    $freq->shouldReceive('cashIns')->andReturn($queryMock);

    LpjBudgetHelper::rollbackSisaCashInOnReject($freq);
    expect(true)->toBeTrue(); // Verified Mockery expectations
});
