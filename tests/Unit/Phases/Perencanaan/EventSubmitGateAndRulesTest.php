<?php

use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Event\EventBudgetRuleHelper;
use Tests\TestCase;

uses(TestCase::class);

test('getSubmitBlockReason blocks when linimasa is empty', function () {
    $event = new TanggalPelaksanaanKegiatan();
    $event->setRelation('linimasaProgramKerja', collect([]));

    $reason = $event->getSubmitBlockReason();
    expect($reason)->toBe('Perlu membuat linimasa terlebih dahulu');
});

test('getSubmitBlockReason blocks when linimasa dates or PIC are incomplete', function () {
    $incompleteItem = (object) [
        'rencana_mulai' => '2026-08-01',
        'rencana_selesai' => null, // incomplete
        'id_employee' => 10,
        'input_phase' => 'Design',
        'aktual_selesai' => '2026-08-05',
    ];

    $event = new TanggalPelaksanaanKegiatan();
    $event->setRelation('linimasaProgramKerja', collect([$incompleteItem]));

    $reason = $event->getSubmitBlockReason();
    expect($reason)->toBe('Tidak bisa submit: Rencana mulai, rencana selesai, dan PIC di linimasa event perlu dilengkapi.');
});

test('getSubmitBlockReason blocks when planning phase tasks are not yet finished', function () {
    $unfinishedPlanningItem = (object) [
        'rencana_mulai' => '2026-08-01',
        'rencana_selesai' => '2026-08-10',
        'id_employee' => 10,
        'input_phase' => 'Planning',
        'aktual_selesai' => null, // unfinished planning task
    ];

    $event = new TanggalPelaksanaanKegiatan();
    $event->setRelation('linimasaProgramKerja', collect([$unfinishedPlanningItem]));

    $reason = $event->getSubmitBlockReason();
    expect($reason)->toBe('Tidak bisa submit: Terdapat fase Planning yang belum diselesaikan.');
});

test('getSubmitBlockReason returns null when all linimasa requirements are met', function () {
    $validPlanningItem = (object) [
        'rencana_mulai' => '2026-08-01',
        'rencana_selesai' => '2026-08-10',
        'id_employee' => 10,
        'input_phase' => 'Planning',
        'aktual_selesai' => '2026-08-09',
    ];

    $validPrepItem = (object) [
        'rencana_mulai' => '2026-08-11',
        'rencana_selesai' => '2026-08-15',
        'id_employee' => 12,
        'input_phase' => 'Preparation',
        'aktual_selesai' => null, // preparation unfinished is okay at submit proposal time
    ];

    $event = new TanggalPelaksanaanKegiatan();
    $event->setRelation('linimasaProgramKerja', collect([$validPlanningItem, $validPrepItem]));

    $reason = $event->getSubmitBlockReason();
    expect($reason)->toBeNull();
});

test('EventBudgetRuleHelper correctly assesses budget changes between design snapshot and active planning', function () {
    // 1. Event without budget lines
    $eventNoBudget = Mockery::mock(TanggalPelaksanaanKegiatan::class);
    $relationMock = Mockery::mock();
    $relationMock->shouldReceive('exists')->andReturn(false);
    $eventNoBudget->shouldReceive('anggaranProgramKerja')->andReturn($relationMock);

    $result = EventBudgetRuleHelper::checkBudgetRule($eventNoBudget);
    expect($result['status'])->toBeTrue()
        ->and($result['message'])->toBe('Event tidak memiliki budget')
        ->and($result['color'])->toBe('success');

    // 2. Event with budget increase (+25%)
    $eventIncrease = Mockery::mock(TanggalPelaksanaanKegiatan::class);
    $anggaranMock = Mockery::mock();
    $anggaranMock->shouldReceive('exists')->andReturn(true);
    $anggaranMock->shouldReceive('sum')->with('total_budget_line')->andReturn(1250000); // 1.25M
    $eventIncrease->shouldReceive('anggaranProgramKerja')->andReturn($anggaranMock);

    $updateMock = Mockery::mock();
    $updateMock->shouldReceive('sum')->with('total_budget_line')->andReturn(1000000); // 1.0M (baseline)
    $eventIncrease->shouldReceive('updateAnggaranProgramKerja')->andReturn($updateMock);

    $resultIncrease = EventBudgetRuleHelper::checkBudgetRule($eventIncrease);
    expect($resultIncrease['status'])->toBeTrue()
        ->and($resultIncrease['message'])->toBe('Perubahan budget: +25%')
        ->and($resultIncrease['color'])->toBe('warning');

    // 3. Event with budget decrease (-10%)
    $eventDecrease = Mockery::mock(TanggalPelaksanaanKegiatan::class);
    $anggaranMockDec = Mockery::mock();
    $anggaranMockDec->shouldReceive('exists')->andReturn(true);
    $anggaranMockDec->shouldReceive('sum')->with('total_budget_line')->andReturn(900000); // 900k
    $eventDecrease->shouldReceive('anggaranProgramKerja')->andReturn($anggaranMockDec);

    $updateMockDec = Mockery::mock();
    $updateMockDec->shouldReceive('sum')->with('total_budget_line')->andReturn(1000000); // 1.0M
    $eventDecrease->shouldReceive('updateAnggaranProgramKerja')->andReturn($updateMockDec);

    $resultDecrease = EventBudgetRuleHelper::checkBudgetRule($eventDecrease);
    expect($resultDecrease['status'])->toBeTrue()
        ->and($resultDecrease['message'])->toBe('Perubahan budget: -10%')
        ->and($resultDecrease['color'])->toBe('success');
});
