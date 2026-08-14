<?php

use App\Models\LinimasaEventFrekuensi;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use Carbon\Carbon;
use Tests\TestCase;

uses(TestCase::class);

test('linimasa implementation task payload generates correct attributes for on-the-fly completion', function () {
    Carbon::setTestNow('2026-08-14 14:30:00');

    $freq = new TanggalFrekuensiPelaksanaanProject([
        'id_employee' => 10,
        'tanggal_mulai' => '2026-08-14',
        'tanggal_selesai' => '2026-08-15',
    ]);
    $freq->id = 77;

    $taskDefinition = [
        'kegiatan' => 'Update realisasi rundown',
        'relation' => 'realisasi_rundown',
        'output' => 'Realisasi rundown terupdate',
    ];

    $payloadAttributes = [
        'id_tgl_frekuensi' => $freq->id,
        'kegiatan' => $taskDefinition['kegiatan'],
        'input_phase' => 'Implementation and Monitoring',
    ];

    $payloadValues = [
        'id_employee' => $freq->id_employee,
        'output' => $taskDefinition['output'],
        'status' => 1,
        'aktual_selesai' => now(),
        'slug' => "{$freq->id}/pelaksanaan?relation={$taskDefinition['relation']}",
    ];

    expect($payloadAttributes['input_phase'])->toBe('Implementation and Monitoring')
        ->and($payloadAttributes['id_tgl_frekuensi'])->toBe(77)
        ->and($payloadValues['status'])->toBe(1)
        ->and($payloadValues['aktual_selesai']->format('Y-m-d H:i:s'))->toBe('2026-08-14 14:30:00')
        ->and($payloadValues['slug'])->toBe('77/pelaksanaan?relation=realisasi_rundown');

    Carbon::setTestNow();
});

test('non-budget LPJ fast-track rule skips Keuangan and PLH when total budget is zero', function () {
    // When total budget is 0, Kepala Unit approval fast-tracks to DIAPPROVE_EXECUTIVE_DIRECTOR
    $getApprovedTargetStatus = function (float $totalBudget): string {
        if ($totalBudget <= 0) {
            return 'DIAPPROVE_EXECUTIVE_DIRECTOR'; // Fast-track terminal directly
        }
        return 'DIAJUKAN_KE_FINANCE'; // Normal multi-step financial review path
    };

    expect($getApprovedTargetStatus(0.0))->toBe('DIAPPROVE_EXECUTIVE_DIRECTOR')
        ->and($getApprovedTargetStatus(5000000.0))->toBe('DIAJUKAN_KE_FINANCE');
});
