<?php

use App\Enums\StatusApproval;
use App\Models\ApprovalProjectReport;
use Carbon\Carbon;
use Tests\TestCase;

uses(TestCase::class);

test('ApprovalProjectReport state transitions follow 2-stage approval workflow', function () {
    Carbon::setTestNow('2026-08-14 08:00:00');

    $report = new ApprovalProjectReport([
        'id_program_kerja' => 42,
        'status_report' => 1,
        'status_approved' => StatusApproval::DIAJUKAN,
        'stamp_waktu_diajukan' => now(),
    ]);

    expect($report->status_approved)->toBe(StatusApproval::DIAJUKAN)
        ->and($report->status_approved->value)->toBe(3);

    // 1. KU approves -> DIAJUKAN_KE_PLH (4)
    Carbon::setTestNow('2026-08-14 10:00:00');
    $report->status_approved = StatusApproval::DIAJUKAN_KE_PLH;
    $report->stamp_waktu_diapprove_kepala_unit = now();

    expect($report->status_approved)->toBe(StatusApproval::DIAJUKAN_KE_PLH)
        ->and($report->status_approved->value)->toBe(4)
        ->and($report->stamp_waktu_diapprove_kepala_unit->format('Y-m-d H:i:s'))->toBe('2026-08-14 10:00:00');

    // 2. PLH approves -> DIAPPROVE_PLH (6, Terminal)
    Carbon::setTestNow('2026-08-14 14:00:00');
    $report->status_approved = StatusApproval::DIAPPROVE_PLH;
    $report->stamp_waktu_diapprove_plh = now();

    expect($report->status_approved)->toBe(StatusApproval::DIAPPROVE_PLH)
        ->and($report->status_approved->value)->toBe(6)
        ->and($report->stamp_waktu_diapprove_plh->format('Y-m-d H:i:s'))->toBe('2026-08-14 14:00:00');

    Carbon::setTestNow();
});

test('ApprovalProjectReport handles KU and PLH rejection states and allows resubmission', function () {
    $report = new ApprovalProjectReport([
        'id_program_kerja' => 42,
        'status_approved' => StatusApproval::DIAJUKAN,
    ]);

    // KU rejects -> DIREJECT_KEPALA_UNIT (2)
    $report->status_approved = StatusApproval::DIREJECT_KEPALA_UNIT;
    $report->catatan = 'Indikator outcome perlu dilengkapi';

    expect($report->status_approved)->toBe(StatusApproval::DIREJECT_KEPALA_UNIT)
        ->and($report->status_approved->value)->toBe(2);

    // PIC resubmits -> DIAJUKAN (3)
    $report->status_approved = StatusApproval::DIAJUKAN;
    expect($report->status_approved)->toBe(StatusApproval::DIAJUKAN);

    // PLH rejects -> DIREJECT_PLH (5)
    $report->status_approved = StatusApproval::DIREJECT_PLH;
    $report->catatan = 'Refleksi anggaran belum lengkap';

    expect($report->status_approved)->toBe(StatusApproval::DIREJECT_PLH)
        ->and($report->status_approved->value)->toBe(5);
});
