<?php

use App\Enums\StatusApprovalProposal;
use App\Models\ApprovalProposal;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use Carbon\Carbon;
use Tests\TestCase;

test('happy path 1: proposal with budget moves from DIAJUKAN to DIAJUKAN_KE_FINANCE to DIAPPROVE_FINANCE', function () {
    Carbon::setTestNow('2026-08-14 08:00:00');

    $proposal = new ApprovalProposal([
        'status_approved' => null,
    ]);

    // 1. PIC submits proposal -> DIAJUKAN
    $proposal->status_approved = StatusApprovalProposal::DIAJUKAN;
    $proposal->stamp_diajukan_ke_kepala_unit = now();

    expect($proposal->status_approved)->toBe(StatusApprovalProposal::DIAJUKAN)
        ->and($proposal->stamp_diajukan_ke_kepala_unit->format('Y-m-d H:i:s'))->toBe('2026-08-14 08:00:00')
        ->and($proposal->status_approved->isApprovedOrAdvancedKU())->toBeFalse()
        ->and($proposal->status_approved->isReadyForPersiapan())->toBeFalse();

    // 2. Kepala Unit approves (event has budget) -> DIAJUKAN_KE_FINANCE
    Carbon::setTestNow('2026-08-15 10:00:00');
    $proposal->status_approved = StatusApprovalProposal::DIAJUKAN_KE_FINANCE;
    $proposal->stamp_diapprove_kepala_unit = now();

    expect($proposal->status_approved)->toBe(StatusApprovalProposal::DIAJUKAN_KE_FINANCE)
        ->and($proposal->status_approved->isPendingFinance())->toBeTrue()
        ->and($proposal->status_approved->isApprovedOrAdvancedKU())->toBeTrue()
        ->and($proposal->status_approved->isReadyForPersiapan())->toBeFalse();

    // 3. Keuangan approves (budget <= 5% baseline) -> DIAPPROVE_FINANCE (Terminal)
    Carbon::setTestNow('2026-08-16 11:30:00');
    $proposal->status_approved = StatusApprovalProposal::DIAPPROVE_FINANCE;
    $proposal->stamp_waktu_approved = now();

    expect($proposal->status_approved)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($proposal->status_approved->isReadyForPersiapan())->toBeTrue()
        ->and($proposal->status_approved->isPendingFinance())->toBeFalse()
        ->and($proposal->stamp_waktu_approved->format('Y-m-d H:i:s'))->toBe('2026-08-16 11:30:00');

    Carbon::setTestNow();
});

test('happy path 2: proposal without budget is approved directly by Kepala Unit as terminal DIAPPROVE_KEPALA_UNIT', function () {
    Carbon::setTestNow('2026-08-14 08:00:00');

    $proposal = new ApprovalProposal([
        'status_approved' => StatusApprovalProposal::DIAJUKAN,
        'stamp_diajukan_ke_kepala_unit' => now(),
    ]);

    // Kepala Unit approves non-budget event -> DIAPPROVE_KEPALA_UNIT directly
    Carbon::setTestNow('2026-08-14 14:00:00');
    $proposal->status_approved = StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT;
    $proposal->stamp_diapprove_kepala_unit = now();

    expect($proposal->status_approved)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
        ->and($proposal->status_approved->isReadyForPersiapan())->toBeTrue()
        ->and($proposal->status_approved->isApprovedOrAdvancedKU())->toBeTrue()
        ->and($proposal->status_approved->isPendingFinance())->toBeFalse();

    Carbon::setTestNow();
});

test('escalation flow: over-budget proposal escalates through Keuangan to PLH to Yayasan and reaches DIAPPROVE_FINANCE', function () {
    Carbon::setTestNow('2026-08-14 08:00:00');

    $proposal = new ApprovalProposal([
        'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_FINANCE,
        'stamp_diapprove_kepala_unit' => now(),
    ]);

    // 1. Keuangan escalates to PLH because budget exceeds 5% baseline -> DIAJUKAN_KE_EXECUTIVE_DIRECTOR
    Carbon::setTestNow('2026-08-15 09:00:00');
    $proposal->status_approved = StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR;
    $proposal->stamp_waktu_under_review = now();

    expect($proposal->status_approved)->toBe(StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR)
        ->and(in_array($proposal->status_approved, StatusApprovalProposal::pendingED()))->toBeTrue()
        ->and($proposal->status_approved->isReadyForPersiapan())->toBeFalse();

    // 2. PLH escalates to Foundation -> DIAJUKAN_KE_YAYASAN
    Carbon::setTestNow('2026-08-16 10:00:00');
    $proposal->status_approved = StatusApprovalProposal::DIAJUKAN_KE_YAYASAN;
    $proposal->stamp_waktu_under_review = now();

    expect($proposal->status_approved)->toBe(StatusApprovalProposal::DIAJUKAN_KE_YAYASAN)
        ->and(in_array($proposal->status_approved, StatusApprovalProposal::pendingYayasan()))->toBeTrue()
        ->and($proposal->status_approved->isReadyForPersiapan())->toBeFalse();

    // 3. Yayasan approves and expands baseline -> DIAPPROVE_FINANCE
    Carbon::setTestNow('2026-08-17 15:00:00');
    $proposal->status_approved = StatusApprovalProposal::DIAPPROVE_FINANCE;
    $proposal->stamp_waktu_approved = now();

    expect($proposal->status_approved)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($proposal->status_approved->isReadyForPersiapan())->toBeTrue();

    Carbon::setTestNow();
});

test('unit SLA escalation: unit bypasses delayed Kepala Unit review after 5 working days', function () {
    Carbon::setTestNow('2026-08-14 08:00:00');

    // Case A: Event with budget -> DIAJUKAN_KE_FINANCE_OLEH_UNIT
    $proposalWithBudget = new ApprovalProposal([
        'status_approved' => StatusApprovalProposal::DIAJUKAN,
        'stamp_diajukan_ke_kepala_unit' => now(),
    ]);

    $proposalWithBudget->status_approved = StatusApprovalProposal::DIAJUKAN_KE_FINANCE_OLEH_UNIT;
    $proposalWithBudget->stamp_diapprove_kepala_unit = now();
    $proposalWithBudget->stamp_waktu_under_review = now();

    expect($proposalWithBudget->status_approved->isPendingFinance())->toBeTrue()
        ->and($proposalWithBudget->status_approved->isApprovedOrAdvancedKU())->toBeTrue()
        ->and($proposalWithBudget->status_approved->isReadyForPersiapan())->toBeFalse();

    // Case B: Event without budget -> DIAPPROVE_UNIT (Terminal)
    $proposalNoBudget = new ApprovalProposal([
        'status_approved' => StatusApprovalProposal::DIAJUKAN,
        'stamp_diajukan_ke_kepala_unit' => now(),
    ]);

    $proposalNoBudget->status_approved = StatusApprovalProposal::DIAPPROVE_UNIT;
    $proposalNoBudget->stamp_diapprove_kepala_unit = now();
    $proposalNoBudget->stamp_waktu_under_review = now();

    expect($proposalNoBudget->status_approved->isReadyForPersiapan())->toBeTrue()
        ->and($proposalNoBudget->status_approved->isApprovedOrAdvancedKU())->toBeTrue();

    Carbon::setTestNow();
});

test('rejection and resubmission across all stages resets status back to DIAJUKAN', function () {
    $rejectedStatuses = [
        StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
        StatusApprovalProposal::DIREJECT_FINANCE,
        StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR,
        StatusApprovalProposal::DIREJECT_YAYASAN,
    ];

    foreach ($rejectedStatuses as $status) {
        $proposal = new ApprovalProposal([
            'status_approved' => $status,
        ]);

        expect($proposal->status_approved->isRejected())->toBeTrue()
            ->and($proposal->status_approved->isReadyForPersiapan())->toBeFalse();

        // Resubmit
        $proposal->status_approved = StatusApprovalProposal::DIAJUKAN;
        $proposal->stamp_diajukan_ke_kepala_unit = now();

        expect($proposal->status_approved)->toBe(StatusApprovalProposal::DIAJUKAN)
            ->and($proposal->status_approved->isRejected())->toBeFalse();
    }
});
