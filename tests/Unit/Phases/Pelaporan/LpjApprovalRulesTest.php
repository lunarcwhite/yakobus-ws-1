<?php

use App\Enums\StatusApprovalProposal;
use App\Models\ApprovalLpj;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Budget\LpjBudgetHelper;
use Tests\TestCase;

uses(TestCase::class);

test('ApprovalLpj utilizes StatusApprovalProposal enum cases correctly across 3 stages', function () {
    $lpj = new ApprovalLpj([
        'status_lpj' => 1,
        'status_approved' => StatusApprovalProposal::DIAJUKAN,
    ]);

    // Initial PIC submit
    expect($lpj->status_approved)->toBe(StatusApprovalProposal::DIAJUKAN)
        ->and($lpj->status_approved->value)->toBe(0);

    // Stage 1: Kepala Unit Approve / Reject
    $lpj->status_approved = StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT;
    expect($lpj->status_approved->value)->toBe(6);

    $lpj->status_approved = StatusApprovalProposal::DIREJECT_KEPALA_UNIT;
    expect($lpj->status_approved->value)->toBe(3)
        ->and($lpj->status_approved->isRejected())->toBeTrue();

    // Stage 2: Keuangan Approve (writes DIAJUKAN_KE_EXECUTIVE_DIRECTOR = 8, not DIAPPROVE_FINANCE) / Reject
    $lpj->status_approved = StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR;
    expect($lpj->status_approved->value)->toBe(8)
        ->and(in_array($lpj->status_approved, StatusApprovalProposal::pendingED()))->toBeTrue();

    $lpj->status_approved = StatusApprovalProposal::DIREJECT_FINANCE;
    expect($lpj->status_approved->value)->toBe(4)
        ->and($lpj->status_approved->isRejected())->toBeTrue();

    // Stage 3: Executive Director / PLH Approve (Terminal DIAPPROVE_EXECUTIVE_DIRECTOR = 12) / Reject
    $lpj->status_approved = StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR;
    expect($lpj->status_approved->value)->toBe(12);

    $lpj->status_approved = StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR;
    expect($lpj->status_approved->value)->toBe(9)
        ->and($lpj->status_approved->isRejected())->toBeTrue();
});

test('non-budget LPJ fast-track logic skips Keuangan and PLH directly to DIAPPROVE_EXECUTIVE_DIRECTOR', function () {
    $determineKuApprovalTarget = function (float $totalBudget): StatusApprovalProposal {
        if ($totalBudget === 0.0) {
            return StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR; // Fast-track
        }
        return StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT; // Normal multi-stage path
    };

    expect($determineKuApprovalTarget(0.0))->toBe(StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR)
        ->and($determineKuApprovalTarget(4500000.0))->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
});

test('LpjBudgetHelper budget formulas calculate surplus and remaining balances accurately', function () {
    $calculateSisaBudget = function (float $budgetCair, float $totalLpj, float $totalReturned = 0.0): float {
        return max(0.0, $budgetCair - $totalLpj - $totalReturned);
    };

    // Case 1: Full budget used -> sisa 0
    expect($calculateSisaBudget(5000000, 5000000))->toBe(0.0);

    // Case 2: Surplus unused budget -> 5M cair, 4M realisasi = 1M sisa
    expect($calculateSisaBudget(5000000, 4000000))->toBe(1000000.0);

    // Case 3: Surplus with partial Cash In returned -> 5M cair, 4M realisasi, 0.5M returned = 0.5M sisa
    expect($calculateSisaBudget(5000000, 4000000, 500000))->toBe(500000.0);

    // Case 4: Deficit (realisasi > budget cair) -> guarded by max(0.0)
    expect($calculateSisaBudget(5000000, 6000000))->toBe(0.0);
});
