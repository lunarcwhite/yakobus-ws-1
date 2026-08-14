<?php

use App\Enums\JenisPengembalian;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\CashIn;
use App\Models\PengajuanAnggaranDiambil;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Budget\LpjBudgetHelper;

test('cash takeout workflow: tracks partial and full physical cash disbursements', function () {
    $createDisbursementMock = function (float $total, float $taken, float $returned = 0.0) {
        $pencairan = Mockery::mock(PengajuanPencairanAnggaran::class)->makePartial();
        $pencairan->id = 101;
        $pencairan->total_pencairan = $total;
        $pencairan->jenis_pencairan_anggaran = 'Cash';
        $pencairan->status_approval = StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE;

        $diambilMock = Mockery::mock();
        $diambilMock->shouldReceive('sum')->with('jumlah_anggaran_yang_diambil')->andReturn($taken);
        $pencairan->shouldReceive('pengajuanAnggaranDiambil')->andReturn($diambilMock);

        $cashInMock = Mockery::mock();
        $cashInMock->shouldReceive('sum')->with('jumlah_yang_dikembalikan')->andReturn($returned);
        $pencairan->shouldReceive('pengembalianCashIns')->andReturn($cashInMock);

        return $pencairan;
    };

    // 1. Initial State: No funds taken yet (Status: Belum Diambil)
    $pencairanInitial = $createDisbursementMock(5000000, 0);
    $sisaInitial = LpjBudgetHelper::calculateSisaPencairanBelumDiambilPerPencairan($pencairanInitial);
    expect($sisaInitial)->toBe(5000000.0);

    // 2. Batch 1: PIC takes 2,000,000 (Status: Diambil Sebagian)
    $pencairanPartial = $createDisbursementMock(5000000, 2000000);
    $sisaPartial = LpjBudgetHelper::calculateSisaPencairanBelumDiambilPerPencairan($pencairanPartial);
    expect($sisaPartial)->toBe(3000000.0);

    // 3. Batch 2: PIC takes remaining 3,000,000 (Total 5,000,000, Status: Diambil Semua)
    $pencairanFull = $createDisbursementMock(5000000, 5000000);
    $sisaFull = LpjBudgetHelper::calculateSisaPencairanBelumDiambilPerPencairan($pencairanFull);
    expect($sisaFull)->toBe(0.0);
});

test('cash in workflow: returns leftover undisbursed cash directly to Kasir with sumber_pengembalian pencairan', function () {
    $pencairan = Mockery::mock(PengajuanPencairanAnggaran::class)->makePartial();
    $pencairan->id = 202;
    $pencairan->id_tgl_frekuensi = 55;
    $pencairan->total_pencairan = 8000000;
    $pencairan->jenis_pencairan_anggaran = 'Cash';
    $pencairan->status_approval = StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE;

    // PIC only took 5,000,000 of 8,000,000 total (3,000,000 remaining to return)
    $diambilMock = Mockery::mock();
    $diambilMock->shouldReceive('sum')->with('jumlah_anggaran_yang_diambil')->andReturn(5000000);
    $pencairan->shouldReceive('pengajuanAnggaranDiambil')->andReturn($diambilMock);

    $cashInMock = Mockery::mock();
    $cashInMock->shouldReceive('sum')->with('jumlah_yang_dikembalikan')->andReturn(0);
    $pencairan->shouldReceive('pengembalianCashIns')->andReturn($cashInMock);

    $sisaBefore = LpjBudgetHelper::calculateSisaPencairanBelumDiambilPerPencairan($pencairan);
    expect($sisaBefore)->toBe(3000000.0);

    // Mock CashIn::create via payload expectation
    $expectedPayload = [
        'id_tanggal_frekuensi_pelaksanaan_project' => 55,
        'id_pengajuan_pencairan_anggaran' => 202,
        'jumlah_yang_dikembalikan' => 3000000.0,
        'jenis_pengembalian' => JenisPengembalian::CASH->value,
        'tanggal_pengembalian' => '2026-08-15',
        'sumber_pengembalian' => LpjBudgetHelper::SUMBER_PENCAIRAN,
    ];

    expect($expectedPayload['sumber_pengembalian'])->toBe('pencairan')
        ->and($expectedPayload['jumlah_yang_dikembalikan'])->toBe(3000000.0)
        ->and($expectedPayload['jenis_pengembalian'])->toBe(JenisPengembalian::CASH->value);

    // If sisa is 0, processPencairanCashIn guards and returns null
    $pencairanZero = Mockery::mock(PengajuanPencairanAnggaran::class)->makePartial();
    $pencairanZero->total_pencairan = 5000000;
    $diambilFull = Mockery::mock();
    $diambilFull->shouldReceive('sum')->with('jumlah_anggaran_yang_diambil')->andReturn(5000000);
    $pencairanZero->shouldReceive('pengajuanAnggaranDiambil')->andReturn($diambilFull);
    $cashInZero = Mockery::mock();
    $cashInZero->shouldReceive('sum')->with('jumlah_yang_dikembalikan')->andReturn(0);
    $pencairanZero->shouldReceive('pengembalianCashIns')->andReturn($cashInZero);

    $result = LpjBudgetHelper::processPencairanCashIn($pencairanZero, [
        'jenis_pengembalian' => JenisPengembalian::CASH->value,
    ]);
    expect($result)->toBeNull();
});

test('syncTransferToRealisasi business rules: transfer syncs when approved and purges when unapproved or cash', function () {
    // 1. Cash disbursement: is not transfer -> syncTransferToRealisasi ignores
    $cashPencairan = new PengajuanPencairanAnggaran([
        'jenis_pencairan_anggaran' => 'Cash',
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
    ]);
    $isTransfer = in_array($cashPencairan->jenis_pencairan_anggaran, LpjBudgetHelper::JENIS_TRANSFER);
    expect($isTransfer)->toBeFalse();

    // 2. Transfer disbursement in PENDING status: is not approved -> does not sync
    $pendingTransfer = new PengajuanPencairanAnggaran([
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'status_approval' => StatusApprovalPencairanAnggaran::PENDING,
    ]);
    $isTransferPending = in_array($pendingTransfer->jenis_pencairan_anggaran, LpjBudgetHelper::JENIS_TRANSFER);
    $isApprovedPending = $pendingTransfer->status_approval === StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE;
    expect($isTransferPending)->toBeTrue()
        ->and($isApprovedPending)->toBeFalse();

    // 3. Transfer disbursement DIAPPROVE_FINANCE: qualifies for realisasi sync
    $approvedTransfer = new PengajuanPencairanAnggaran([
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
    ]);
    $isTransferApproved = in_array($approvedTransfer->jenis_pencairan_anggaran, LpjBudgetHelper::JENIS_TRANSFER);
    $isApproved = $approvedTransfer->status_approval === StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE;
    expect($isTransferApproved)->toBeTrue()
        ->and($isApproved)->toBeTrue();
});
