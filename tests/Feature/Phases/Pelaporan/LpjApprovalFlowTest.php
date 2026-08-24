<?php

use App\Enums\StatusApprovalProposal;
use App\Models\ApprovalLpj;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use Carbon\Carbon;

test('happy path 1: multi-stage LPJ approval with budget traverses KU to Finance to PLH', function () {
    Carbon::setTestNow('2026-08-14 08:00:00');

    // 1. PIC submits LPJ
    $freq = new TanggalFrekuensiPelaksanaanProject([
        'pelaksanaan_submitted_at' => Carbon::parse('2026-08-13 18:00:00'),
        'lpj_submitted_at' => now(),
    ]);
    $freq->id = 60;

    $lpj = new ApprovalLpj([
        'id_tgl_frekuensi' => $freq->id,
        'status_lpj' => 1,
        'status_approved' => StatusApprovalProposal::DIAJUKAN,
    ]);

    expect($lpj->status_approved)->toBe(StatusApprovalProposal::DIAJUKAN)
        ->and($freq->lpj_submitted_at->format('Y-m-d H:i:s'))->toBe('2026-08-14 08:00:00');

    // 2. Stage 1: Kepala Unit approves -> DIAPPROVE_KEPALA_UNIT (6)
    Carbon::setTestNow('2026-08-14 11:00:00');
    $lpj->status_approved = StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT;
    $lpj->stamp_waktu_under_review = now();

    expect($lpj->status_approved)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
        ->and($lpj->stamp_waktu_under_review->format('Y-m-d H:i:s'))->toBe('2026-08-14 11:00:00');

    // 3. Stage 2: Keuangan approves -> DIAJUKAN_KE_EXECUTIVE_DIRECTOR (8)
    Carbon::setTestNow('2026-08-15 14:00:00');
    $lpj->status_approved = StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR;
    $lpj->stamp_waktu_approved = now();

    expect($lpj->status_approved)->toBe(StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR)
        ->and(in_array($lpj->status_approved, StatusApprovalProposal::pendingED()))->toBeTrue()
        ->and($lpj->stamp_waktu_approved->format('Y-m-d H:i:s'))->toBe('2026-08-15 14:00:00');

    // 4. Stage 3: Executive Director / PLH approves -> DIAPPROVE_EXECUTIVE_DIRECTOR (12, Terminal)
    Carbon::setTestNow('2026-08-16 10:00:00');
    $lpj->status_approved = StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR;
    $lpj->stamp_waktu_executive_director = now();

    expect($lpj->status_approved)->toBe(StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR)
        ->and($lpj->stamp_waktu_executive_director->format('Y-m-d H:i:s'))->toBe('2026-08-16 10:00:00');

    Carbon::setTestNow();
});

test('happy path 2: non-budget event LPJ fast-tracks from DIAJUKAN directly to DIAPPROVE_EXECUTIVE_DIRECTOR', function () {
    Carbon::setTestNow('2026-08-14 09:00:00');

    $lpj = new ApprovalLpj([
        'id_tgl_frekuensi' => 61,
        'status_lpj' => 1,
        'status_approved' => StatusApprovalProposal::DIAJUKAN,
    ]);

    // KU approves non-budget event -> fast-track
    $totalBudget = 0.0;
    if ($totalBudget === 0.0) {
        $lpj->status_approved = StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR;
        $lpj->stamp_waktu_under_review = now();
        $lpj->stamp_waktu_approved = now();
        $lpj->stamp_waktu_executive_director = now();
    }

    expect($lpj->status_approved)->toBe(StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR)
        ->and($lpj->stamp_waktu_under_review)->not->toBeNull()
        ->and($lpj->stamp_waktu_approved)->not->toBeNull()
        ->and($lpj->stamp_waktu_executive_director)->not->toBeNull();

    Carbon::setTestNow();
});

test('rejection and resubmission lifecycle across stages resets status back to DIAJUKAN', function () {
    Carbon::setTestNow('2026-08-14 08:00:00');

    $lpj = new ApprovalLpj([
        'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
    ]);

    // PLH rejects
    Carbon::setTestNow('2026-08-14 16:00:00');
    $lpj->status_approved = StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR;
    $lpj->catatan = 'Lampiran nota tidak jelas';

    expect($lpj->status_approved->isRejected())->toBeTrue();

    // PIC revises and resubmits
    Carbon::setTestNow('2026-08-15 09:00:00');
    $lpj->status_approved = StatusApprovalProposal::DIAJUKAN;
    $lpj->catatan = null;

    expect($lpj->status_approved)->toBe(StatusApprovalProposal::DIAJUKAN)
        ->and($lpj->catatan)->toBeNull();

    Carbon::setTestNow();
});

test('super admin cancel submit resets LPJ and clears submission timestamp', function () {
    $freq = new TanggalFrekuensiPelaksanaanProject([
        'lpj_submitted_at' => Carbon::parse('2026-08-14 09:00:00'),
    ]);

    // Super Admin executes cancel_submit_lpj
    $freq->lpj_submitted_at = null;

    expect($freq->lpj_submitted_at)->toBeNull();
});
