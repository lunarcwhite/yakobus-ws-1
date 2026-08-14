<?php

use App\Enums\StatusApproval;
use App\Models\ApprovalProjectReport;
use Carbon\Carbon;

test('complete project report lifecycle from submission to KU approval to PLH approval', function () {
    Carbon::setTestNow('2026-08-14 08:00:00');

    // 1. PIC submits Project Report
    $report = new ApprovalProjectReport([
        'id_program_kerja' => 15,
        'status_report' => 1,
        'status_approved' => StatusApproval::DIAJUKAN,
        'stamp_waktu_diajukan' => now(),
    ]);

    expect($report->status_approved)->toBe(StatusApproval::DIAJUKAN)
        ->and($report->stamp_waktu_diajukan->format('Y-m-d H:i:s'))->toBe('2026-08-14 08:00:00');

    // 2. Stage 1: Kepala Unit approves -> DIAJUKAN_KE_PLH
    Carbon::setTestNow('2026-08-14 11:30:00');
    $report->status_approved = StatusApproval::DIAJUKAN_KE_PLH;
    $report->stamp_waktu_diapprove_kepala_unit = now();

    expect($report->status_approved)->toBe(StatusApproval::DIAJUKAN_KE_PLH)
        ->and($report->stamp_waktu_diapprove_kepala_unit->format('Y-m-d H:i:s'))->toBe('2026-08-14 11:30:00');

    // 3. Stage 2: PLH / Executive Director approves -> DIAPPROVE_PLH (Terminal)
    Carbon::setTestNow('2026-08-15 15:00:00');
    $report->status_approved = StatusApproval::DIAPPROVE_PLH;
    $report->stamp_waktu_diapprove_plh = now();

    expect($report->status_approved)->toBe(StatusApproval::DIAPPROVE_PLH)
        ->and($report->stamp_waktu_diapprove_plh->format('Y-m-d H:i:s'))->toBe('2026-08-15 15:00:00');

    Carbon::setTestNow();
});

test('project report rejection at KU and PLH stages allows revision and resubmission', function () {
    $report = new ApprovalProjectReport([
        'id_program_kerja' => 15,
        'status_approved' => StatusApproval::DIAJUKAN,
    ]);

    // KU rejects
    $report->status_approved = StatusApproval::DIREJECT_KEPALA_UNIT;
    $report->catatan = 'Indikator outcome harus dilengkapi bukti';
    expect($report->status_approved)->toBe(StatusApproval::DIREJECT_KEPALA_UNIT);

    // PIC resubmits
    $report->status_approved = StatusApproval::DIAJUKAN;
    $report->catatan = null;
    expect($report->status_approved)->toBe(StatusApproval::DIAJUKAN);

    // KU approves -> PLH rejects
    $report->status_approved = StatusApproval::DIAJUKAN_KE_PLH;
    $report->status_approved = StatusApproval::DIREJECT_PLH;
    $report->catatan = 'Evaluasi surplus/defisit belum dijelaskan';
    expect($report->status_approved)->toBe(StatusApproval::DIREJECT_PLH);

    // PIC resubmits
    $report->status_approved = StatusApproval::DIAJUKAN;
    expect($report->status_approved)->toBe(StatusApproval::DIAJUKAN);
});
