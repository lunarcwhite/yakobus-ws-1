<?php

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\GroupCek;
use App\Models\IfJenisPengajuanPencairanAnggaranIsTransfer;
use App\Models\PengajuanPencairanAnggaran;
use Carbon\Carbon;

test('happy path 1: cash disbursement moves from PENDING to DIAJUKAN_KE_FINANCE to DIAPPROVE_FINANCE with group cek', function () {
    Carbon::setTestNow('2026-08-14 08:00:00');

    // 1. PIC creates draft pengajuan pencairan
    $pencairan = new PengajuanPencairanAnggaran([
        'jenis_pencairan_anggaran' => 'Cash',
        'total_pencairan' => 5000000,
        'tanggal_dibutuhkan' => '2026-08-20',
        'status_approval' => StatusApprovalPencairanAnggaran::PENDING,
    ]);

    expect($pencairan->status_approval)->toBe(StatusApprovalPencairanAnggaran::PENDING)
        ->and($pencairan->status_approval->isCanEdit())->toBeTrue()
        ->and($pencairan->submitted_at)->toBeNull()
        ->and($pencairan->approved_at)->toBeNull();

    // 2. PIC submits to Finance (gate: ≥ 3 working days for Cash)
    $batasWaktu = StatusApprovalPencairanAnggaran::getBatasWaktuSubmit($pencairan->jenis_pencairan_anggaran);
    expect($batasWaktu)->toBe(3);

    Carbon::setTestNow('2026-08-14 08:30:00');
    $pencairan->status_approval = StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE;
    $pencairan->submitted_at = now();

    expect($pencairan->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
        ->and($pencairan->status_approval->isCanEdit())->toBeFalse()
        ->and($pencairan->submitted_at->format('Y-m-d H:i:s'))->toBe('2026-08-14 08:30:00');

    // 3. Keuangan approves cash disbursement & assigns Group Cek
    Carbon::setTestNow('2026-08-15 14:00:00');
    $groupCek = new GroupCek(['no_cek' => 'CK-887766']);
    $groupCek->id = 99;

    $pencairan->status_approval = StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE;
    $pencairan->approved_at = now();
    $pencairan->id_group_cek = $groupCek->id;

    expect($pencairan->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
        ->and($pencairan->approved_at->format('Y-m-d H:i:s'))->toBe('2026-08-15 14:00:00')
        ->and($pencairan->id_group_cek)->toBe(99)
        ->and($pencairan->status_approval->isCanEdit())->toBeFalse();

    Carbon::setTestNow();
});

test('happy path 2: transfer disbursement moves from PENDING to DIAJUKAN_KE_FINANCE to DIAPPROVE_FINANCE with transfer payload', function () {
    Carbon::setTestNow('2026-08-14 09:00:00');

    // 1. PIC creates draft transfer pengajuan pencairan
    $pencairan = new PengajuanPencairanAnggaran([
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'total_pencairan' => 12500000,
        'tanggal_dibutuhkan' => '2026-08-16',
        'status_approval' => StatusApprovalPencairanAnggaran::PENDING,
    ]);

    $transferInfo = new IfJenisPengajuanPencairanAnggaranIsTransfer([
        'nama_bank' => 'BCA',
        'atas_nama' => 'PT Vendor Event Jaya',
        'no_rekening' => '1234567890',
    ]);
    $pencairan->setRelation('ifJenisPengajuanPencairanAnggaranIsTransfer', $transferInfo);

    // Gate for Transfer requires at least 1 working day
    expect(StatusApprovalPencairanAnggaran::getBatasWaktuSubmit($pencairan->jenis_pencairan_anggaran))->toBe(1);

    // 2. PIC submits to Finance
    $pencairan->status_approval = StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE;
    $pencairan->submitted_at = now();

    // 3. Keuangan approves transfer disbursement
    Carbon::setTestNow('2026-08-14 15:00:00');
    $pencairan->status_approval = StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE;
    $pencairan->approved_at = now();

    expect($pencairan->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
        ->and($pencairan->approved_at->format('Y-m-d H:i:s'))->toBe('2026-08-14 15:00:00')
        ->and($pencairan->ifJenisPengajuanPencairanAnggaranIsTransfer->nama_bank)->toBe('BCA');

    Carbon::setTestNow();
});

test('rejection lifecycle: Finance rejects pengajuan, enabling PIC editing and resubmission', function () {
    Carbon::setTestNow('2026-08-14 08:00:00');

    $pencairan = new PengajuanPencairanAnggaran([
        'jenis_pencairan_anggaran' => 'Cash',
        'total_pencairan' => 7500000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE,
        'submitted_at' => now(),
    ]);

    expect($pencairan->status_approval->isCanEdit())->toBeFalse();

    // 1. Keuangan rejects pengajuan with reason/timestamp
    Carbon::setTestNow('2026-08-14 11:00:00');
    $pencairan->status_approval = StatusApprovalPencairanAnggaran::DIREJECT_FINANCE;
    $pencairan->rejected_at = now();

    expect($pencairan->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)
        ->and($pencairan->rejected_at->format('Y-m-d H:i:s'))->toBe('2026-08-14 11:00:00')
        // Status allows PIC to edit and resubmit
        ->and($pencairan->status_approval->isCanEdit())->toBeTrue();

    // 2. PIC updates total amount & resubmits
    Carbon::setTestNow('2026-08-14 13:00:00');
    $pencairan->total_pencairan = 6500000;
    $pencairan->status_approval = StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE;
    $pencairan->submitted_at = now();
    $pencairan->rejected_at = null;

    expect($pencairan->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
        ->and($pencairan->total_pencairan)->toBe(6500000)
        ->and($pencairan->submitted_at->format('Y-m-d H:i:s'))->toBe('2026-08-14 13:00:00')
        ->and($pencairan->rejected_at)->toBeNull()
        ->and($pencairan->status_approval->isCanEdit())->toBeFalse();

    Carbon::setTestNow();
});

test('super admin unapprove action resets approval/rejection state back to DIAJUKAN_KE_FINANCE', function () {
    Carbon::setTestNow('2026-08-14 10:00:00');

    // Case A: Unapprove from DIAPPROVE_FINANCE
    $pencairanApproved = new PengajuanPencairanAnggaran([
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
        'approved_at' => now(),
        'id_group_cek' => 45,
    ]);

    // Super Admin unapproves
    $pencairanApproved->status_approval = StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE;
    $pencairanApproved->approved_at = null;
    $pencairanApproved->id_group_cek = null;

    expect($pencairanApproved->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
        ->and($pencairanApproved->approved_at)->toBeNull()
        ->and($pencairanApproved->id_group_cek)->toBeNull();

    // Case B: Unapprove from DIREJECT_FINANCE
    $pencairanRejected = new PengajuanPencairanAnggaran([
        'status_approval' => StatusApprovalPencairanAnggaran::DIREJECT_FINANCE,
        'rejected_at' => now(),
    ]);

    $pencairanRejected->status_approval = StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE;
    $pencairanRejected->rejected_at = null;

    expect($pencairanRejected->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
        ->and($pencairanRejected->rejected_at)->toBeNull();

    Carbon::setTestNow();
});
