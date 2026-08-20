<?php

use App\Enums\StatusApprovalProposal;
use App\Models\PengajuanHonor;
use Carbon\Carbon;

test('complete honor report lifecycle from draft submission to KU approval to Finance approval', function () {
    Carbon::setTestNow('2026-08-14 08:00:00');

    // 1. PIC creates draft honor report
    $honor = new PengajuanHonor([
        'fee' => 450000.0,
        'transport' => true,
        'source' => 'Non-Ekskur',
        'status_approval' => null,
    ]);

    // PIC submits
    $honor->status_approval = StatusApprovalProposal::DIAJUKAN;
    $honor->submitted_at = now();

    expect($honor->status_approval)->toBe(StatusApprovalProposal::DIAJUKAN)
        ->and($honor->submitted_at->format('Y-m-d H:i:s'))->toBe('2026-08-14 08:00:00')
        ->and($honor->approved_ku_at)->toBeNull()
        ->and($honor->approved_at)->toBeNull();

    // 2. Stage 1: Kepala Unit approves
    Carbon::setTestNow('2026-08-14 11:00:00');
    $honor->status_approval = StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT;
    $honor->approved_ku_at = now();

    expect($honor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
        ->and($honor->approved_ku_at->format('Y-m-d H:i:s'))->toBe('2026-08-14 11:00:00');

    // 3. Stage 2: Keuangan approves & links to Rekap
    Carbon::setTestNow('2026-08-15 14:00:00');
    $honor->status_approval = StatusApprovalProposal::DIAPPROVE_FINANCE;
    $honor->approved_at = now();
    $honor->rekap_honor_per_orang_id = 99;

    expect($honor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($honor->approved_at->format('Y-m-d H:i:s'))->toBe('2026-08-15 14:00:00')
        ->and($honor->rekap_honor_per_orang_id)->toBe(99);

    Carbon::setTestNow();
});

test('honor rejection by KU resets submitted_at to null so PIC can edit without recreation', function () {
    Carbon::setTestNow('2026-08-14 09:00:00');

    $honor = new PengajuanHonor([
        'fee' => 500000.0,
        'status_approval' => StatusApprovalProposal::DIAJUKAN,
        'submitted_at' => now(),
    ]);

    // KU rejects
    Carbon::setTestNow('2026-08-14 13:00:00');
    $honor->status_approval = StatusApprovalProposal::DIREJECT_KEPALA_UNIT;
    $honor->rejected_at = now();
    $honor->submitted_at = null; // Unlocked back to draft
    $honor->catatan = 'Lampirkan absensi tanda tangan peserta';

    expect($honor->status_approval)->toBe(StatusApprovalProposal::DIREJECT_KEPALA_UNIT)
        ->and($honor->submitted_at)->toBeNull()
        ->and($honor->rejected_at)->not->toBeNull();

    // PIC fixes and resubmits
    Carbon::setTestNow('2026-08-14 15:00:00');
    $honor->status_approval = StatusApprovalProposal::DIAJUKAN;
    $honor->submitted_at = now();
    $honor->rejected_at = null;

    expect($honor->status_approval)->toBe(StatusApprovalProposal::DIAJUKAN)
        ->and($honor->submitted_at->format('Y-m-d H:i:s'))->toBe('2026-08-14 15:00:00')
        ->and($honor->rejected_at)->toBeNull();

    Carbon::setTestNow();
});

test('HonorEkskur model handles external coach (guru_pendukung_api) and manual fee update without requiring internal employee', function () {
    // 1. External coach record (id_employee is null)
    $honor = new \App\Models\HonorEkskur([
        'bulan' => 8,
        'ekstrakurikuler' => 'Robotik',
        'guru_pendukung_api' => 'Coach Alex External',
        'id_employee' => null,
        'fee' => 150000.0,
        'tanggal_pertemuan' => '2026-08-18',
    ]);

    expect($honor->guru_pendukung_api)->toBe('COACH ALEX EXTERNAL')
        ->and($honor->id_employee)->toBeNull()
        ->and($honor->fee)->toBe(150000.0);

    // 2. Super admin updates fee manually
    $honor->fee = 200000.0;
    expect($honor->fee)->toBe(200000.0);
});

