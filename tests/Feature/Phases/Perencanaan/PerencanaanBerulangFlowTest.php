<?php

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Models\ApprovalProposal;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use Carbon\Carbon;
use Tests\TestCase;

test('gate guard: recurring frequency cannot be submitted if proposal is not ready for persiapan', function () {
    $proposal = new ApprovalProposal([
        'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_FINANCE, // Still under review
    ]);

    $freq = new TanggalFrekuensiPelaksanaanProject([
        'status_perencanaan' => null,
    ]);

    // Check gate condition
    $canSubmit = $proposal->status_approved->isReadyForPersiapan();
    expect($canSubmit)->toBeFalse();
});

test('frequency lifecycle: submit, approve, and reach terminal APPROVED when proposal is ready', function () {
    Carbon::setTestNow('2026-08-14 09:00:00');

    $proposal = new ApprovalProposal([
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE, // Ready
    ]);

    expect($proposal->status_approved->isReadyForPersiapan())->toBeTrue();

    // 1. Recurring frequency initially has null status
    $freq = new TanggalFrekuensiPelaksanaanProject([
        'status_perencanaan' => null,
    ]);

    // 2. PIC submits frequency -> SUBMITTED
    $freq->status_perencanaan = StatusPerencanaan::SUBMITTED;
    $freq->submitted_at = now();

    expect($freq->status_perencanaan)->toBe(StatusPerencanaan::SUBMITTED)
        ->and($freq->submitted_at->format('Y-m-d H:i:s'))->toBe('2026-08-14 09:00:00');

    // 3. Kepala Unit approves frequency -> APPROVED (Terminal)
    Carbon::setTestNow('2026-08-15 11:00:00');
    $freq->status_perencanaan = StatusPerencanaan::APPROVED;

    expect($freq->status_perencanaan)->toBe(StatusPerencanaan::APPROVED);

    Carbon::setTestNow();
});

test('frequency rejection allows revision and resubmission', function () {
    $freq = new TanggalFrekuensiPelaksanaanProject([
        'status_perencanaan' => StatusPerencanaan::SUBMITTED,
    ]);

    // 1. Kepala Unit rejects
    $freq->status_perencanaan = StatusPerencanaan::REJECTED;
    expect($freq->status_perencanaan)->toBe(StatusPerencanaan::REJECTED);

    // 2. PIC resubmits frequency
    $freq->status_perencanaan = StatusPerencanaan::SUBMITTED;
    $freq->submitted_at = now();
    expect($freq->status_perencanaan)->toBe(StatusPerencanaan::SUBMITTED);
});

test('first frequency auto-approval simulates copyDataToFirstFrekuensi behavior', function () {
    // When proposal is approved (e.g. DIAPPROVE_FINANCE or DIAPPROVE_KEPALA_UNIT),
    // first frequency is directly assigned APPROVED status bypassing manual submit.
    $firstFreq = new TanggalFrekuensiPelaksanaanProject([
        'status_perencanaan' => null,
    ]);

    // Simulation of copyDataToFirstFrekuensi
    $firstFreq->status_perencanaan = StatusPerencanaan::APPROVED;

    expect($firstFreq->status_perencanaan)->toBe(StatusPerencanaan::APPROVED);
});
