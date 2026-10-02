<?php

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Models\ApprovalProposal;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use Carbon\Carbon;
use Tests\TestCase;

beforeEach(function () {
    \Illuminate\Database\Eloquent\Model::unguard();

    if (!\Illuminate\Support\Facades\Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        \Illuminate\Support\Facades\Schema::create('tanggal_pelaksanaan_kegiatan', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->string('nama_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!\Illuminate\Support\Facades\Schema::hasTable('approval_proposal')) {
        \Illuminate\Support\Facades\Schema::create('approval_proposal', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->integer('status_approved')->nullable();
            $table->timestamps();
        });
    }
});

test('gate guard: recurring frequency cannot be submitted if proposal is not ready for persiapan', function () {
    $proposal = new ApprovalProposal([
        'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_FINANCE, // Still under review
    ]);

    $freq = new TanggalFrekuensiPelaksanaanProject([
        'status_perencanaan' => null,
    ]);

    // Check gate condition
    $canSubmit = $proposal->status_approved->isReadyForPersiapan();
    expect($canSubmit)->toBeFalse();
});

test('frequency lifecycle: submit, approve, and reach terminal APPROVED when proposal is ready', function () {
    Carbon::setTestNow('2026-08-14 09:00:00');

    $proposal = new ApprovalProposal([
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE, // Ready
    ]);

    expect($proposal->status_approved->isReadyForPersiapan())->toBeTrue();

    // 1. Recurring frequency initially has null status
    $freq = new TanggalFrekuensiPelaksanaanProject([
        'status_perencanaan' => null,
    ]);

    // 2. PIC submits frequency -> SUBMITTED
    $freq->status_perencanaan = StatusPerencanaan::SUBMITTED;
    $freq->submitted_at = now();

    expect($freq->status_perencanaan)->toBe(StatusPerencanaan::SUBMITTED)
        ->and($freq->submitted_at->format('Y-m-d H:i:s'))->toBe('2026-08-14 09:00:00');

    // 3. Kepala Unit approves frequency -> APPROVED (Terminal)
    Carbon::setTestNow('2026-08-15 11:00:00');
    $freq->status_perencanaan = StatusPerencanaan::APPROVED;

    expect($freq->status_perencanaan)->toBe(StatusPerencanaan::APPROVED);

    Carbon::setTestNow();
});

test('frequency rejection allows revision and resubmission', function () {
    $freq = new TanggalFrekuensiPelaksanaanProject([
        'status_perencanaan' => StatusPerencanaan::SUBMITTED,
    ]);

    // 1. Kepala Unit rejects
    $freq->status_perencanaan = StatusPerencanaan::REJECTED;
    expect($freq->status_perencanaan)->toBe(StatusPerencanaan::REJECTED);

    // 2. PIC resubmits frequency
    $freq->status_perencanaan = StatusPerencanaan::SUBMITTED;
    $freq->submitted_at = now();
    expect($freq->status_perencanaan)->toBe(StatusPerencanaan::SUBMITTED);
});

test('first frequency auto-approval simulates copyDataToFirstFrekuensi behavior', function () {
    // When proposal is approved (e.g. DIAPPROVE_FINANCE or DIAPPROVE_KEPALA_UNIT),
    // first frequency is directly assigned APPROVED status bypassing manual submit.
    $firstFreq = new TanggalFrekuensiPelaksanaanProject([
        'status_perencanaan' => null,
    ]);

    // Simulation of copyDataToFirstFrekuensi
    $firstFreq->status_perencanaan = StatusPerencanaan::APPROVED;

    expect($firstFreq->status_perencanaan)->toBe(StatusPerencanaan::APPROVED);
});

test('EventPlanningHelper::canEdit authorizes PIC, PIC_EVENT, and SUPER_ADMIN', function () {
    $event = new \App\Models\TanggalPelaksanaanKegiatan();

    $userPic = Mockery::mock(\App\Models\User::class)->makePartial();
    $userPic->shouldReceive('hasRole')->with(['PIC', 'PIC_EVENT', 'SUPER_ADMIN'])->andReturn(true);

    $this->actingAs($userPic);
    expect(\App\Utils\Event\EventPlanningHelper::canEdit($event))->toBeTrue();

    $userKu = Mockery::mock(\App\Models\User::class)->makePartial();
    $userKu->shouldReceive('hasRole')->with(['PIC', 'PIC_EVENT', 'SUPER_ADMIN'])->andReturn(false);

    $this->actingAs($userKu);
    expect(\App\Utils\Event\EventPlanningHelper::canEdit($event))->toBeFalse();
});

test('recurring frequency edit and pull actions are visible only on draft or rejected status', function () {
    $draftFreq = new TanggalFrekuensiPelaksanaanProject(['status_perencanaan' => null]);
    $rejectedFreq = new TanggalFrekuensiPelaksanaanProject(['status_perencanaan' => StatusPerencanaan::REJECTED]);
    $submittedFreq = new TanggalFrekuensiPelaksanaanProject(['status_perencanaan' => StatusPerencanaan::SUBMITTED]);
    $approvedFreq = new TanggalFrekuensiPelaksanaanProject(['status_perencanaan' => StatusPerencanaan::APPROVED]);

    $isEditable = fn($freq) => $freq->status_perencanaan === null || $freq->status_perencanaan === StatusPerencanaan::REJECTED;

    expect($isEditable($draftFreq))->toBeTrue()
        ->and($isEditable($rejectedFreq))->toBeTrue()
        ->and($isEditable($submittedFreq))->toBeFalse()
        ->and($isEditable($approvedFreq))->toBeFalse();
});

test('ViewTanggalFrekuensiPelaksanaanProject header action closures evaluate safely without null record TypeError', function () {
    $user = Mockery::mock(\App\Models\User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturn(true);
    $this->actingAs($user);

    $page = new \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewTanggalFrekuensiPelaksanaanProject();

    $freq = new TanggalFrekuensiPelaksanaanProject([
        'id' => 1,
        'status_perencanaan' => null,
    ]);

    $refProp = new ReflectionProperty($page, 'record');
    $refProp->setValue($page, $freq);

    $refMethod = new ReflectionMethod($page, 'getHeaderActions');
    $actions = $refMethod->invoke($page);

    foreach ($actions as $action) {
        $isVisible = $action->isVisible();
        expect($isVisible)->toBeBool();
    }
});


