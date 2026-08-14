<?php

use App\Enums\StatusApproval;
use App\Models\ProgramKerja;
use App\Models\User;
use App\Services\ProgramKerjaStatusUpdater;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;

beforeEach(function () {
    $this->updater = app(ProgramKerjaStatusUpdater::class);
});

test('complete happy path approval journey from PENDING to terminal DIAPPROVE_PLH', function () {
    Carbon::setTestNow('2026-08-14 09:00:00');

    // Create a mockable or stateful ProgramKerja instance
    $proker = new ProgramKerja([
        'nama_program_kerja' => 'RKT Workshop Robotika',
        'status_approval' => StatusApproval::PENDING,
    ]);

    // Mock Users
    $picUser = Mockery::mock(User::class);
    $picUser->shouldReceive('hasRole')->with('KEPALA_UNIT')->andReturn(false);
    $picUser->shouldReceive('hasRole')->with('PLH')->andReturn(false);

    $kuUser = Mockery::mock(User::class);
    $kuUser->shouldReceive('hasRole')->with('KEPALA_UNIT')->andReturn(true);
    $kuUser->shouldReceive('hasRole')->with('PLH')->andReturn(false);

    $plhUser = Mockery::mock(User::class);
    $plhUser->shouldReceive('hasRole')->with('KEPALA_UNIT')->andReturn(false);
    $plhUser->shouldReceive('hasRole')->with('PLH')->andReturn(true);

    // Mock DB update behavior on model
    $prokerState = [
        'status_approval' => StatusApproval::PENDING,
        'status_changed_by' => null,
        'status_phase' => null,
        'stamps_diajukan' => null,
        'stamps_diapprove_kepala_unit' => null,
        'stamps_diapprove_plh' => null,
        'batas_waktu_diapprove' => null,
    ];

    $modelMock = Mockery::mock($proker)->makePartial();
    $modelMock->shouldReceive('update')->andReturnUsing(function ($attributes) use (&$prokerState, $modelMock) {
        foreach ($attributes as $k => $v) {
            $prokerState[$k] = $v;
            $modelMock->{$k} = $v;
        }
        return true;
    });

    // 1. STEP 1: PIC submits -> DIAJUKAN
    $this->updater->update(
        record: $modelMock,
        toStatus: StatusApproval::DIAJUKAN,
        phase: 'Diajukan',
        actor: $picUser
    );

    expect($modelMock->status_approval)->toBe(StatusApproval::DIAJUKAN)
        ->and($prokerState['status_changed_by'])->toBe('Unit')
        ->and($prokerState['status_phase'])->toBe('Diajukan')
        ->and($prokerState['stamps_diajukan'])->not->toBeNull()
        ->and($prokerState['batas_waktu_diapprove'])->not->toBeNull();

    // 2. STEP 2: Kepala Unit approves -> DIAPPROVE_KEPALA_UNIT
    Carbon::setTestNow('2026-08-15 14:00:00');
    $this->updater->update(
        record: $modelMock,
        toStatus: StatusApproval::DIAPPROVE_KEPALA_UNIT,
        phase: 'Approved',
        actor: $kuUser
    );

    expect($modelMock->status_approval)->toBe(StatusApproval::DIAPPROVE_KEPALA_UNIT)
        ->and($prokerState['status_changed_by'])->toBe('Kepala Unit')
        ->and($prokerState['status_phase'])->toBe('Approved')
        ->and($prokerState['stamps_diapprove_kepala_unit'])->not->toBeNull();

    // 3. STEP 3: Kepala Unit forwards to PLH -> DIAJUKAN_KE_PLH
    Carbon::setTestNow('2026-08-16 10:00:00');
    $this->updater->update(
        record: $modelMock,
        toStatus: StatusApproval::DIAJUKAN_KE_PLH,
        phase: 'Approved',
        actor: $kuUser
    );

    expect($modelMock->status_approval)->toBe(StatusApproval::DIAJUKAN_KE_PLH)
        ->and($prokerState['status_changed_by'])->toBe('Kepala Unit')
        ->and($prokerState['status_phase'])->toBe('Approved');

    // 4. STEP 4: PLH approves -> DIAPPROVE_PLH (Terminal)
    Carbon::setTestNow('2026-08-17 11:30:00');
    $this->updater->update(
        record: $modelMock,
        toStatus: StatusApproval::DIAPPROVE_PLH,
        phase: 'Approved',
        actor: $plhUser
    );

    expect($modelMock->status_approval)->toBe(StatusApproval::DIAPPROVE_PLH)
        ->and($prokerState['status_changed_by'])->toBe('PLH')
        ->and($prokerState['status_phase'])->toBe('Approved')
        ->and($prokerState['stamps_diapprove_plh'])->not->toBeNull();

    Carbon::setTestNow();
});

test('fast-track path for GA1/GA2 skips Kepala Unit directly to DIAJUKAN_KE_PLH and approves', function () {
    $prokerState = [
        'status_approval' => StatusApproval::PENDING,
    ];

    $modelMock = Mockery::mock(new ProgramKerja())->makePartial();
    $modelMock->status_approval = StatusApproval::PENDING;
    $modelMock->shouldReceive('update')->andReturnUsing(function ($attributes) use (&$prokerState, $modelMock) {
        foreach ($attributes as $k => $v) {
            $prokerState[$k] = $v;
            $modelMock->{$k} = $v;
        }
        return true;
    });

    $plhUser = Mockery::mock(User::class);
    $plhUser->shouldReceive('hasRole')->with('KEPALA_UNIT')->andReturn(false);
    $plhUser->shouldReceive('hasRole')->with('PLH')->andReturn(true);

    // Fast-track submit directly to DIAJUKAN_KE_PLH
    // In bulk / fast-track, updater can be called with enforceTransition=false or valid transition
    $payloadFastTrack = $this->updater->payload(
        toStatus: StatusApproval::DIAJUKAN_KE_PLH,
        phase: 'Diajukan Langsung ke Pelaksana Harian (ED)'
    );

    expect($payloadFastTrack['status_approval'])->toBe(StatusApproval::DIAJUKAN_KE_PLH)
        ->and($payloadFastTrack['status_phase'])->toBe('Diajukan Langsung ke Pelaksana Harian (ED)');

    // Simulate direct fast-track update
    $modelMock->update($payloadFastTrack);
    expect($modelMock->status_approval)->toBe(StatusApproval::DIAJUKAN_KE_PLH);

    // PLH approves fast-tracked project
    $this->updater->update(
        record: $modelMock,
        toStatus: StatusApproval::DIAPPROVE_PLH,
        phase: 'Approved',
        actor: $plhUser
    );

    expect($modelMock->status_approval)->toBe(StatusApproval::DIAPPROVE_PLH)
        ->and($prokerState['status_changed_by'])->toBe('PLH');
});

test('rejection by Kepala Unit allows resubmission to DIAJUKAN', function () {
    $modelMock = Mockery::mock(new ProgramKerja())->makePartial();
    $modelMock->status_approval = StatusApproval::DIAJUKAN;
    $modelMock->shouldReceive('update')->andReturnUsing(function ($attributes) use ($modelMock) {
        foreach ($attributes as $k => $v) {
            $modelMock->{$k} = $v;
        }
        return true;
    });

    $kuUser = Mockery::mock(User::class);
    $kuUser->shouldReceive('hasRole')->with('KEPALA_UNIT')->andReturn(true);
    $kuUser->shouldReceive('hasRole')->with('PLH')->andReturn(false);

    $picUser = Mockery::mock(User::class);
    $picUser->shouldReceive('hasRole')->with('KEPALA_UNIT')->andReturn(false);
    $picUser->shouldReceive('hasRole')->with('PLH')->andReturn(false);

    // 1. Kepala Unit Rejects
    $this->updater->update(
        record: $modelMock,
        toStatus: StatusApproval::DIREJECT_KEPALA_UNIT,
        phase: 'Rejected',
        actor: $kuUser
    );
    expect($modelMock->status_approval)->toBe(StatusApproval::DIREJECT_KEPALA_UNIT);

    // 2. PIC Resubmits
    $this->updater->update(
        record: $modelMock,
        toStatus: StatusApproval::DIAJUKAN,
        phase: 'Diajukan',
        actor: $picUser
    );
    expect($modelMock->status_approval)->toBe(StatusApproval::DIAJUKAN);
});

test('rejection by PLH allows resubmission to DIAJUKAN or DIAJUKAN_KE_PLH', function () {
    $modelMock = Mockery::mock(new ProgramKerja())->makePartial();
    $modelMock->status_approval = StatusApproval::DIAJUKAN_KE_PLH;
    $modelMock->shouldReceive('update')->andReturnUsing(function ($attributes) use ($modelMock) {
        foreach ($attributes as $k => $v) {
            $modelMock->{$k} = $v;
        }
        return true;
    });

    $plhUser = Mockery::mock(User::class);
    $plhUser->shouldReceive('hasRole')->with('KEPALA_UNIT')->andReturn(false);
    $plhUser->shouldReceive('hasRole')->with('PLH')->andReturn(true);

    // 1. PLH Rejects
    $this->updater->update(
        record: $modelMock,
        toStatus: StatusApproval::DIREJECT_PLH,
        phase: 'Rejected',
        actor: $plhUser
    );
    expect($modelMock->status_approval)->toBe(StatusApproval::DIREJECT_PLH);

    // 2a. Normal resubmit to DIAJUKAN
    expect($this->updater->canTransition(StatusApproval::DIREJECT_PLH, StatusApproval::DIAJUKAN))->toBeTrue();

    // 2b. Fast-track resubmit directly to DIAJUKAN_KE_PLH
    expect($this->updater->canTransition(StatusApproval::DIREJECT_PLH, StatusApproval::DIAJUKAN_KE_PLH))->toBeTrue();
});

test('updater strictly guards against illegal rollbacks and terminal mutations', function () {
    $modelMock = Mockery::mock(new ProgramKerja())->makePartial();
    $modelMock->status_approval = StatusApproval::DIAJUKAN_KE_PLH;
    $modelMock->shouldReceive('update')->andReturn(true);

    // Illegal: DIAJUKAN_KE_PLH -> DIAJUKAN
    expect(fn() => $this->updater->update($modelMock, StatusApproval::DIAJUKAN))
        ->toThrow(AuthorizationException::class);

    // Illegal: DIAPPROVE_PLH -> anything
    $modelMock->status_approval = StatusApproval::DIAPPROVE_PLH;
    expect(fn() => $this->updater->update($modelMock, StatusApproval::PENDING))
        ->toThrow(AuthorizationException::class);
    expect(fn() => $this->updater->update($modelMock, StatusApproval::DIAJUKAN))
        ->toThrow(AuthorizationException::class);
});
