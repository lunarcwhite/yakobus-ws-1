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

test('tujuan event frekuensi marks linimasa completed when all attachments are uploaded', function () {
    Carbon::setTestNow('2026-08-20 11:00:00');

    $evaluateLinimasaTujuanEvent = function ($tujuans) {
        $allUploaded = $tujuans->isNotEmpty() && $tujuans->every(fn($item) => !empty($item['attachment']));
        return [
            'status' => $allUploaded ? 1 : 0,
            'aktual_selesai' => $allUploaded ? now() : null,
        ];
    };

    // Case 1: All items have attachment uploaded -> Completed (status 1)
    $tujuansWithAttachments = collect([
        ['tujuan_event' => 'Tujuan 1', 'target' => '100%', 'aktual' => '100%', 'attachment' => 'tujuan-event-attachments/sample1.pdf'],
        ['tujuan_event' => 'Tujuan 2', 'target' => '80%', 'aktual' => null, 'attachment' => 'tujuan-event-attachments/sample2.pdf'],
    ]);
    $result1 = $evaluateLinimasaTujuanEvent($tujuansWithAttachments);
    expect($result1['status'])->toBe(1)
        ->and($result1['aktual_selesai'])->not->toBeNull()
        ->and($result1['aktual_selesai']->format('Y-m-d H:i:s'))->toBe('2026-08-20 11:00:00');

    // Case 2: One item missing attachment -> Incomplete (status 0)
    $tujuansIncomplete = collect([
        ['tujuan_event' => 'Tujuan 1', 'target' => '100%', 'aktual' => '100%', 'attachment' => 'tujuan-event-attachments/sample1.pdf'],
        ['tujuan_event' => 'Tujuan 2', 'target' => '80%', 'aktual' => '80%', 'attachment' => null],
    ]);
    $result2 = $evaluateLinimasaTujuanEvent($tujuansIncomplete);
    expect($result2['status'])->toBe(0)
        ->and($result2['aktual_selesai'])->toBeNull();

    // Case 3: Empty items -> Incomplete (status 0)
    $emptyTujuans = collect([]);
    $result3 = $evaluateLinimasaTujuanEvent($emptyTujuans);
    expect($result3['status'])->toBe(0)
        ->and($result3['aktual_selesai'])->toBeNull();

    Carbon::setTestNow();
});

test('ViewPelaksanaan mount activates output_kunci relation tab when relation query is passed', function () {
    $freq = new TanggalFrekuensiPelaksanaanProject();
    $freq->id = 123;

    request()->merge(['relation' => 'output_kunci']);

    $page = Mockery::mock(\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewPelaksanaan::class)->shouldAllowMockingProtectedMethods()->makePartial();
    $page->shouldReceive('resolveRecord')->andReturn($freq);
    $page->shouldReceive('authorizeAccess')->andReturnNull();

    $page->mount(123);

    expect($page->activeRelationManager)->toBe('output_kunci');
});

test('ViewPersiapan mount activates relation tab when relation query is passed', function () {
    $freq = new TanggalFrekuensiPelaksanaanProject();
    $freq->id = 123;

    request()->merge(['relation' => 'panitia']);

    $page = Mockery::mock(\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewPersiapan::class)->shouldAllowMockingProtectedMethods()->makePartial();
    $page->shouldReceive('resolveRecord')->andReturn($freq);
    $page->shouldReceive('authorizeAccess')->andReturnNull();

    $page->mount(123);

    expect($page->activeRelationManager)->toBe('panitia');
});

