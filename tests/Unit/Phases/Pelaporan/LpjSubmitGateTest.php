<?php

use App\Models\KegiatanOutputKunci;
use App\Models\LinimasaProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    \Illuminate\Database\Eloquent\Model::unguard();

    if (!Schema::hasTable('kegiatan_output_kuncis')) {
        Schema::create('kegiatan_output_kuncis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_output_outcome')->nullable();
            $table->timestamps();
        });
    }

    KegiatanOutputKunci::withoutEvents(function () {
        KegiatanOutputKunci::query()->truncate();
        KegiatanOutputKunci::create([
            'id_tgl_event' => 10,
        ]);
    });
});

test('canSubmitLpj returns false when execution phase is not yet submitted', function () {
    /** @var TanggalFrekuensiPelaksanaanProject|\Mockery\MockInterface $freq */
    $freq = Mockery::mock(TanggalFrekuensiPelaksanaanProject::class)->makePartial();
    $freq->id = 10;
    $freq->id_tanggal_pelaksanaan_kegiatan = 10;
    $freq->pelaksanaan_submitted_at = null; // Pelaksanaan not submitted

    $freq->setRelation('outputKunciFrekuensiKegiatan', collect([]));
    
    $relationMock = Mockery::mock();
    $relationMock->shouldReceive('where')->with('kegiatan', 'Update Output Kunci')->andReturnSelf();
    $relationMock->shouldReceive('first')->andReturn(null);
    $freq->shouldReceive('linimasaProgramKerja')->andReturn($relationMock);

    $details = $freq->getLpjSubmitValidationDetails();
    expect($details['can_submit'])->toBeFalse()
        ->and($freq->canSubmitLpj())->toBeFalse()
        ->and($freq->getLpjSubmitBlockReasonSummary())->toContain('Fase Pelaksanaan Event belum disubmit.');
});

test('canSubmitLpj returns false when output kunci linimasa task is incomplete', function () {
    /** @var TanggalFrekuensiPelaksanaanProject|\Mockery\MockInterface $freq */
    $freq = Mockery::mock(TanggalFrekuensiPelaksanaanProject::class)->makePartial();
    $freq->id = 10;
    $freq->id_tanggal_pelaksanaan_kegiatan = 10;
    $freq->pelaksanaan_submitted_at = Carbon::parse('2026-08-14 12:00:00');

    // Output task exists but status is 0 and aktual_selesai is null
    $outputTask = new LinimasaProgramKerja([
        'kegiatan' => 'Update Output Kunci',
        'status' => 0,
        'aktual_selesai' => null,
    ]);

    $freq->setRelation('outputKunciFrekuensiKegiatan', collect([
        (object) ['aktual' => null],
    ]));

    $relationMock = Mockery::mock();
    $relationMock->shouldReceive('where')->with('kegiatan', 'Update Output Kunci')->andReturnSelf();
    $relationMock->shouldReceive('first')->andReturn($outputTask);
    $freq->shouldReceive('linimasaProgramKerja')->andReturn($relationMock);

    $details = $freq->getLpjSubmitValidationDetails();
    expect($details['can_submit'])->toBeFalse()
        ->and($freq->canSubmitLpj())->toBeFalse()
        ->and($freq->getLpjSubmitBlockReasonSummary())->toContain('Kegiatan linimasa "Update Output Kunci" belum aktual selesai');

    $outputReason = collect($details['reasons'])->firstWhere('key', 'output_kunci');
    expect($outputReason)->not->toBeNull()
        ->and($outputReason['action_url'])->toContain('pelaksanaan?relation=output_kunci')
        ->and($outputReason['action_url'])->not->toContain('?tab=Output+Kunci');
});

test('canSubmitLpj returns true and null block summary when all conditions are fulfilled', function () {
    /** @var TanggalFrekuensiPelaksanaanProject|\Mockery\MockInterface $freq */
    $freq = Mockery::mock(TanggalFrekuensiPelaksanaanProject::class)->makePartial();
    $freq->id = 10;
    $freq->id_tanggal_pelaksanaan_kegiatan = 10;
    $freq->pelaksanaan_submitted_at = Carbon::parse('2026-08-14 12:00:00');

    $outputTask = new LinimasaProgramKerja([
        'kegiatan' => 'Update Output Kunci',
        'status' => 1,
        'aktual_selesai' => '2026-08-14 14:00:00',
    ]);

    $freq->setRelation('outputKunciFrekuensiKegiatan', collect([
        (object) ['aktual' => '100% Tercapai'],
    ]));

    $relationMock = Mockery::mock();
    $relationMock->shouldReceive('where')->with('kegiatan', 'Update Output Kunci')->andReturnSelf();
    $relationMock->shouldReceive('first')->andReturn($outputTask);
    $freq->shouldReceive('linimasaProgramKerja')->andReturn($relationMock);

    $details = $freq->getLpjSubmitValidationDetails();
    expect($details['can_submit'])->toBeTrue()
        ->and($freq->canSubmitLpj())->toBeTrue()
        ->and($freq->getLpjSubmitBlockReasonSummary())->toBeNull();
});

test('LPJ submit deadline warning checks if submission date exceeds 30 days after event end date', function () {
    $isPastDeadline = function (?string $endDate, Carbon $submissionDate): bool {
        if (!$endDate) {
            return false;
        }
        $limitDate = Carbon::parse($endDate)->addDays(30)->endOfDay();
        return $submissionDate->isAfter($limitDate);
    };

    $endDate = '2026-08-01';

    // Within 30 days (e.g. 2026-08-20) -> Not past deadline
    expect($isPastDeadline($endDate, Carbon::parse('2026-08-20')))->toBeFalse();

    // Past 30 days (e.g. 2026-09-05) -> Past deadline warning triggered
    expect($isPastDeadline($endDate, Carbon::parse('2026-09-05')))->toBeTrue();
});

test('canSubmitLpj returns true for output_kunci check when event has no target output kunci and no actual output kunci', function () {
    KegiatanOutputKunci::query()->truncate();

    /** @var TanggalFrekuensiPelaksanaanProject|\Mockery\MockInterface $freq */
    $freq = Mockery::mock(TanggalFrekuensiPelaksanaanProject::class)->makePartial();
    $freq->id = 10;
    $freq->id_tanggal_pelaksanaan_kegiatan = 10;
    $freq->pelaksanaan_submitted_at = Carbon::parse('2026-08-14 12:00:00');
    $freq->setRelation('outputKunciFrekuensiKegiatan', collect([]));

    $relationMock = Mockery::mock();
    $relationMock->shouldReceive('where')->with('kegiatan', 'Update Output Kunci')->andReturnSelf();
    $relationMock->shouldReceive('first')->andReturn(null);
    $freq->shouldReceive('linimasaProgramKerja')->andReturn($relationMock);

    $details = $freq->getLpjSubmitValidationDetails();
    $outputKunciReason = collect($details['reasons'])->firstWhere('key', 'output_kunci');

    expect($outputKunciReason['status'])->toBeTrue()
        ->and($outputKunciReason['message'])->toBe('Event tidak memiliki Output Kunci yang disyaratkan.');
});

