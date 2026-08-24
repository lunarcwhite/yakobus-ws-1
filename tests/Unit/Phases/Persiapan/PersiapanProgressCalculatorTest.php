<?php

use App\Enums\StatusApproval;
use App\Enums\StatusPerencanaan;
use App\Models\LinimasaProgramKerja;
use App\Models\ProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Event\EventProgressCalculator;
use Carbon\Carbon;
use Tests\TestCase;

uses(TestCase::class);

test('getPersiapanScore returns 20 for legacy fallback when status_persiapan is not null', function () {
    $freq = new TanggalFrekuensiPelaksanaanProject([
        'status_persiapan' => 1, // Legacy non-null indicator
    ]);

    $score = EventProgressCalculator::getPersiapanScore($freq);
    expect($score)->toBe(20.0);
});

test('getPersiapanScore returns 0 when linimasa has no preparation tasks', function () {
    $freq = new TanggalFrekuensiPelaksanaanProject([
        'status_persiapan' => null,
    ]);
    $freq->setRelation('linimasaProgramKerja', collect([]));

    $score = EventProgressCalculator::getPersiapanScore($freq);
    expect($score)->toBe(0.0);

    // Also when linimasa has only non-Preparation tasks
    $planningTask = new LinimasaProgramKerja([
        'input_phase' => 'Planning',
        'status' => 1,
    ]);
    $freq->setRelation('linimasaProgramKerja', collect([$planningTask]));

    $score2 = EventProgressCalculator::getPersiapanScore($freq);
    expect($score2)->toBe(0.0);
});

test('getPersiapanScore accurately calculates dynamic proportional score based on finished preparation tasks', function () {
    $freq = new TanggalFrekuensiPelaksanaanProject([
        'status_persiapan' => null,
    ]);

    // 4 Preparation tasks: 2 completed (status = 1), 2 pending (status = 0)
    $tasks = collect([
        new LinimasaProgramKerja(['input_phase' => 'Preparation', 'status' => 1]),
        new LinimasaProgramKerja(['input_phase' => 'Preparation', 'status' => 1]),
        new LinimasaProgramKerja(['input_phase' => 'Preparation', 'status' => 0]),
        new LinimasaProgramKerja(['input_phase' => 'Preparation', 'status' => 0]),
    ]);
    $freq->setRelation('linimasaProgramKerja', $tasks);

    // 2/4 * 20 = 10.0
    $score = EventProgressCalculator::getPersiapanScore($freq);
    expect($score)->toBe(10.0);

    // When 3 tasks are completed: 3/4 * 20 = 15.0
    $tasks[2]->status = 1;
    $score3 = EventProgressCalculator::getPersiapanScore($freq);
    expect($score3)->toBe(15.0);

    // When all 4 tasks are completed: 4/4 * 20 = 20.0
    $tasks[3]->status = 1;
    $scoreAll = EventProgressCalculator::getPersiapanScore($freq);
    expect($scoreAll)->toBe(20.0);
});

test('calculateFrequencyScores returns comprehensive score structure including persiapan score', function () {
    $proker = new ProgramKerja([
        'status_approval' => StatusApproval::DIAPPROVE_PLH, // Desain score = 10
    ]);
    $event = new TanggalPelaksanaanKegiatan();
    $event->setRelation('programKerja', $proker);

    $freq = new TanggalFrekuensiPelaksanaanProject([
        'status_perencanaan' => StatusPerencanaan::APPROVED, // Perencanaan score = 20
        'status_persiapan' => null,
    ]);
    $freq->setRelation('tanggalPelaksanaanKegiatan', $event);

    // 5 Preparation tasks: 4 completed -> (4/5) * 20 = 16.0
    $tasks = collect([
        new LinimasaProgramKerja(['input_phase' => 'Preparation', 'status' => 1]),
        new LinimasaProgramKerja(['input_phase' => 'Preparation', 'status' => 1]),
        new LinimasaProgramKerja(['input_phase' => 'Preparation', 'status' => 1]),
        new LinimasaProgramKerja(['input_phase' => 'Preparation', 'status' => 1]),
        new LinimasaProgramKerja(['input_phase' => 'Preparation', 'status' => 0]),
    ]);
    $freq->setRelation('linimasaProgramKerja', $tasks);

    $scores = EventProgressCalculator::calculateFrequencyScores($freq);

    expect($scores)->toBeArray()
        ->and($scores['desain'])->toBe(10.0)
        ->and($scores['perencanaan'])->toBe(20.0)
        ->and($scores['persiapan'])->toBe(16.0)
        ->and($scores['total'])->toBe(46.0);
});
