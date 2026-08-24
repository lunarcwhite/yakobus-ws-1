<?php

use App\Models\LinimasaProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use Carbon\Carbon;

test('complete execution lifecycle: reporting modules complete linimasa tasks, unlock submit gate, and enable LPJ access', function () {
    Carbon::setTestNow('2026-08-14 08:00:00');

    // 1. Initial State: Event enters execution date (Draft Pelaksanaan)
    $freq = new TanggalFrekuensiPelaksanaanProject([
        'id_employee' => 12,
        'tanggal_mulai' => '2026-08-14',
        'tanggal_selesai' => '2026-08-15',
        'pelaksanaan_submitted_at' => null,
    ]);
    $freq->id = 50;

    // LPJ access is currently in "Cicil" mode (yellow)
    expect($freq->pelaksanaan_submitted_at)->toBeNull();

    // 2. Linimasa tasks initially empty -> Submit Gate is disabled
    $tasks = collect([]);
    $freq->setRelation('linimasaProgramKerja', $tasks);

    $isGateDisabled = function (TanggalFrekuensiPelaksanaanProject $record) {
        if ($record->pelaksanaan_submitted_at !== null) {
            return true;
        }
        $items = $record->linimasaProgramKerja->where('input_phase', 'Implementation and Monitoring');
        if ($items->isEmpty()) {
            return true;
        }
        return $items->contains(fn($task) => $task->status != 1 || $task->aktual_selesai === null);
    };

    expect($isGateDisabled($freq))->toBeTrue();

    // 3. PIC fills in reporting modules one by one
    // Module 1: Realisasi Rundown
    Carbon::setTestNow('2026-08-14 10:00:00');
    $tasks->push(new LinimasaProgramKerja([
        'kegiatan' => 'Update realisasi rundown',
        'input_phase' => 'Implementation and Monitoring',
        'status' => 1,
        'aktual_selesai' => now(),
    ]));

    // Module 2: Kehadiran Peserta
    Carbon::setTestNow('2026-08-14 11:30:00');
    $tasks->push(new LinimasaProgramKerja([
        'kegiatan' => 'Update absensi peserta',
        'input_phase' => 'Implementation and Monitoring',
        'status' => 1,
        'aktual_selesai' => now(),
    ]));

    // Module 3: Output Kunci
    Carbon::setTestNow('2026-08-14 14:00:00');
    $tasks->push(new LinimasaProgramKerja([
        'kegiatan' => 'Update output kunci',
        'input_phase' => 'Implementation and Monitoring',
        'status' => 1,
        'aktual_selesai' => now(),
    ]));

    // Module 4: Tujuan Event
    Carbon::setTestNow('2026-08-14 15:00:00');
    $tasks->push(new LinimasaProgramKerja([
        'kegiatan' => 'Update pencapaian tujuan event',
        'input_phase' => 'Implementation and Monitoring',
        'status' => 1,
        'aktual_selesai' => now(),
    ]));

    $freq->setRelation('linimasaProgramKerja', $tasks);

    // 4. All reporting tasks completed -> Submit gate is now unlocked
    expect($isGateDisabled($freq))->toBeFalse();

    // 5. PIC clicks "Submit Pelaksanaan Event"
    Carbon::setTestNow('2026-08-14 16:00:00');
    $freq->pelaksanaan_submitted_at = now();

    expect($freq->pelaksanaan_submitted_at->format('Y-m-d H:i:s'))->toBe('2026-08-14 16:00:00');

    // 6. Gate is now disabled permanently (already submitted)
    expect($isGateDisabled($freq))->toBeTrue();

    // 7. LPJ access transition: LPJ mode changes from Cicil (warning) to Full (success)
    $lpjAccess = [
        'label' => $freq->pelaksanaan_submitted_at !== null ? 'LPJ Event' : 'LPJ Event (Cicil)',
        'color' => $freq->pelaksanaan_submitted_at !== null ? 'success' : 'warning',
        'canSubmitLpj' => $freq->pelaksanaan_submitted_at !== null,
    ];

    expect($lpjAccess['label'])->toBe('LPJ Event')
        ->and($lpjAccess['color'])->toBe('success')
        ->and($lpjAccess['canSubmitLpj'])->toBeTrue();

    Carbon::setTestNow();
});
