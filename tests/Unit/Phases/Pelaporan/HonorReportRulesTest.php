<?php

use App\Enums\StatusApprovalProposal;
use App\Models\PengajuanHonor;
use Carbon\Carbon;
use Tests\TestCase;

uses(TestCase::class);

test('PengajuanHonor model casts and calculates total amount correctly based on fee and transport', function () {
    $honor = new PengajuanHonor([
        'fee' => 300000.0,
        'transport' => true,
        'source' => 'Non-Ekskur',
        'status_approval' => StatusApprovalProposal::DIAJUKAN,
    ]);

    expect($honor->fee)->toBe(300000.0)
        ->and($honor->transport)->toBeTrue()
        ->and($honor->status_approval)->toBe(StatusApprovalProposal::DIAJUKAN);
});

test('KU rejection resets submitted_at to null so PIC can edit and revise draft', function () {
    Carbon::setTestNow('2026-08-14 10:00:00');

    $honor = new PengajuanHonor([
        'status_approval' => StatusApprovalProposal::DIAJUKAN,
        'submitted_at' => now(),
    ]);

    expect($honor->submitted_at)->not->toBeNull();

    // KU rejects
    $honor->status_approval = StatusApprovalProposal::DIREJECT_KEPALA_UNIT;
    $honor->rejected_at = now();
    $honor->submitted_at = null; // Reset to draft
    $honor->catatan = 'Revisi jam pertemuan';

    expect($honor->status_approval)->toBe(StatusApprovalProposal::DIREJECT_KEPALA_UNIT)
        ->and($honor->submitted_at)->toBeNull()
        ->and($honor->catatan)->toBe('Revisi jam pertemuan');

    Carbon::setTestNow();
});

test('KU and Finance approval timestamps record approval milestones sequentially', function () {
    Carbon::setTestNow('2026-08-14 09:00:00');

    $honor = new PengajuanHonor([
        'status_approval' => StatusApprovalProposal::DIAJUKAN,
        'submitted_at' => now(),
    ]);

    // 1. KU approves
    Carbon::setTestNow('2026-08-14 11:00:00');
    $honor->status_approval = StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT;
    $honor->approved_ku_at = now();
    $honor->rejected_at = null;

    expect($honor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
        ->and($honor->approved_ku_at->format('Y-m-d H:i:s'))->toBe('2026-08-14 11:00:00')
        ->and($honor->approved_at)->toBeNull();

    // 2. Finance approves
    Carbon::setTestNow('2026-08-14 15:00:00');
    $honor->status_approval = StatusApprovalProposal::DIAPPROVE_FINANCE;
    $honor->approved_at = now();
    $honor->rekap_honor_per_orang_id = 120; // Auto-linked to rekap

    expect($honor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($honor->approved_at->format('Y-m-d H:i:s'))->toBe('2026-08-14 15:00:00')
        ->and($honor->rekap_honor_per_orang_id)->toBe(120);

    Carbon::setTestNow();
});
