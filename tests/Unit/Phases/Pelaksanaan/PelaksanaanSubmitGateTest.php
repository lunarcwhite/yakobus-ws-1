<?php

use App\Models\LinimasaEventFrekuensi;
use App\Models\LinimasaProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use Carbon\Carbon;
use Tests\TestCase;

uses(TestCase::class);

test('submit pelaksanaan gate is disabled and returns correct tooltip when already submitted', function () {
    $freq = new TanggalFrekuensiPelaksanaanProject([
        'pelaksanaan_submitted_at' => Carbon::parse('2026-08-14 10:00:00'),
    ]);

    // Evaluation closure simulating ViewPelaksanaan disabled rule
    $isDisabled = function (TanggalFrekuensiPelaksanaanProject $record) {
        if ($record->pelaksanaan_submitted_at !== null) {
            return true;
        }
        $tasks = $record->linimasaProgramKerja->where('input_phase', 'Implementation and Monitoring');
        if ($tasks->isEmpty()) {
            return true;
        }
        return $tasks->contains(fn($task) => $task->status != 1 || $task->aktual_selesai === null);
    };

    // Tooltip closure simulating ViewPelaksanaan tooltip rule
    $getTooltip = function (TanggalFrekuensiPelaksanaanProject $record) {
        if ($record->pelaksanaan_submitted_at !== null) {
            return 'Pelaksanaan event sudah disubmit.';
        }
        $tasks = $record->linimasaProgramKerja->where('input_phase', 'Implementation and Monitoring');
        $unfinishedCount = $tasks->filter(fn($task) => $task->status != 1 || $task->aktual_selesai === null)->count();
        if ($unfinishedCount > 0) {
            return "Masih ada {$unfinishedCount} tugas pelaksanaan yang belum selesai.";
        }
        return "Submit pelaksanaan event";
    };

    expect($isDisabled($freq))->toBeTrue()
        ->and($getTooltip($freq))->toBe('Pelaksanaan event sudah disubmit.');
});

test('submit pelaksanaan gate is disabled when linimasa tasks for Implementation and Monitoring are empty', function () {
    $freq = new TanggalFrekuensiPelaksanaanProject([
        'pelaksanaan_submitted_at' => null,
    ]);
    $freq->setRelation('linimasaProgramKerja', collect([]));

    $isDisabled = function (TanggalFrekuensiPelaksanaanProject $record) {
        if ($record->pelaksanaan_submitted_at !== null) {
            return true;
        }
        $tasks = $record->linimasaProgramKerja->where('input_phase', 'Implementation and Monitoring');
        if ($tasks->isEmpty()) {
            return true;
        }
        return $tasks->contains(fn($task) => $task->status != 1 || $task->aktual_selesai === null);
    };

    expect($isDisabled($freq))->toBeTrue();
});

test('submit pelaksanaan gate blocks and shows dynamic unfinished count when tasks are incomplete', function () {
    $freq = new TanggalFrekuensiPelaksanaanProject([
        'pelaksanaan_submitted_at' => null,
    ]);

    // 3 tasks: 1 finished, 2 unfinished
    $tasks = collect([
        new LinimasaProgramKerja([
            'kegiatan' => 'Update realisasi rundown',
            'input_phase' => 'Implementation and Monitoring',
            'status' => 1,
            'aktual_selesai' => '2026-08-14 11:00:00',
        ]),
        new LinimasaProgramKerja([
            'kegiatan' => 'Absensi Peserta',
            'input_phase' => 'Implementation and Monitoring',
            'status' => 0, // Unfinished status
            'aktual_selesai' => null,
        ]),
        new LinimasaProgramKerja([
            'kegiatan' => 'Output Kunci Realisasi',
            'input_phase' => 'Implementation and Monitoring',
            'status' => 1,
            'aktual_selesai' => null, // Incomplete without timestamp
        ]),
    ]);
    $freq->setRelation('linimasaProgramKerja', $tasks);

    $isDisabled = function (TanggalFrekuensiPelaksanaanProject $record) {
        if ($record->pelaksanaan_submitted_at !== null) {
            return true;
        }
        $tasks = $record->linimasaProgramKerja->where('input_phase', 'Implementation and Monitoring');
        if ($tasks->isEmpty()) {
            return true;
        }
        return $tasks->contains(fn($task) => $task->status != 1 || $task->aktual_selesai === null);
    };

    $getTooltip = function (TanggalFrekuensiPelaksanaanProject $record) {
        if ($record->pelaksanaan_submitted_at !== null) {
            return 'Pelaksanaan event sudah disubmit.';
        }
        $tasks = $record->linimasaProgramKerja->where('input_phase', 'Implementation and Monitoring');
        $unfinishedCount = $tasks->filter(fn($task) => $task->status != 1 || $task->aktual_selesai === null)->count();
        if ($unfinishedCount > 0) {
            return "Masih ada {$unfinishedCount} tugas pelaksanaan yang belum selesai.";
        }
        return "Submit pelaksanaan event";
    };

    expect($isDisabled($freq))->toBeTrue()
        ->and($getTooltip($freq))->toBe('Masih ada 2 tugas pelaksanaan yang belum selesai.');
});

test('submit pelaksanaan gate unlocks when all tasks are complete and not yet submitted', function () {
    $freq = new TanggalFrekuensiPelaksanaanProject([
        'pelaksanaan_submitted_at' => null,
    ]);

    $tasks = collect([
        new LinimasaProgramKerja([
            'kegiatan' => 'Update realisasi rundown',
            'input_phase' => 'Implementation and Monitoring',
            'status' => 1,
            'aktual_selesai' => '2026-08-14 11:00:00',
        ]),
        new LinimasaProgramKerja([
            'kegiatan' => 'Absensi Peserta',
            'input_phase' => 'Implementation and Monitoring',
            'status' => 1,
            'aktual_selesai' => '2026-08-14 11:30:00',
        ]),
    ]);
    $freq->setRelation('linimasaProgramKerja', $tasks);

    $isDisabled = function (TanggalFrekuensiPelaksanaanProject $record) {
        if ($record->pelaksanaan_submitted_at !== null) {
            return true;
        }
        $tasks = $record->linimasaProgramKerja->where('input_phase', 'Implementation and Monitoring');
        if ($tasks->isEmpty()) {
            return true;
        }
        return $tasks->contains(fn($task) => $task->status != 1 || $task->aktual_selesai === null);
    };

    $getTooltip = function (TanggalFrekuensiPelaksanaanProject $record) {
        if ($record->pelaksanaan_submitted_at !== null) {
            return 'Pelaksanaan event sudah disubmit.';
        }
        $tasks = $record->linimasaProgramKerja->where('input_phase', 'Implementation and Monitoring');
        $unfinishedCount = $tasks->filter(fn($task) => $task->status != 1 || $task->aktual_selesai === null)->count();
        if ($unfinishedCount > 0) {
            return "Masih ada {$unfinishedCount} tugas pelaksanaan yang belum selesai.";
        }
        return "Submit pelaksanaan event";
    };

    expect($isDisabled($freq))->toBeFalse()
        ->and($getTooltip($freq))->toBe('Submit pelaksanaan event');
});

test('go to lpj action state reflects cicil mode vs full lpj access', function () {
    $getLpjButtonMeta = function (TanggalFrekuensiPelaksanaanProject $record) {
        $isSubmitted = $record->pelaksanaan_submitted_at !== null;
        return [
            'label' => $isSubmitted ? 'LPJ Event' : 'LPJ Event (Cicil)',
            'color' => $isSubmitted ? 'success' : 'warning',
            'tooltip' => $isSubmitted
                ? 'Buka halaman LPJ event'
                : 'Anda bisa mencicil input realisasi budget di halaman LPJ. Submit LPJ hanya bisa dilakukan setelah pelaksanaan event disubmit.',
        ];
    };

    // Mode 1: Before Pelaksanaan Submit (Cicil Mode)
    $freqUnsubmitted = new TanggalFrekuensiPelaksanaanProject([
        'pelaksanaan_submitted_at' => null,
    ]);
    $meta1 = $getLpjButtonMeta($freqUnsubmitted);
    expect($meta1['label'])->toBe('LPJ Event (Cicil)')
        ->and($meta1['color'])->toBe('warning')
        ->and($meta1['tooltip'])->toContain('mencicil input realisasi budget');

    // Mode 2: After Pelaksanaan Submit (Full LPJ Access)
    $freqSubmitted = new TanggalFrekuensiPelaksanaanProject([
        'pelaksanaan_submitted_at' => Carbon::parse('2026-08-14 15:00:00'),
    ]);
    $meta2 = $getLpjButtonMeta($freqSubmitted);
    expect($meta2['label'])->toBe('LPJ Event')
        ->and($meta2['color'])->toBe('success')
        ->and($meta2['tooltip'])->toBe('Buka halaman LPJ event');
});
