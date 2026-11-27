<?php

use App\Enums\StatusApproval;
use App\Services\ProgramKerjaStatusUpdater;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Tests\TestCase;

uses(TestCase::class);

test('canTransition allows all valid forward transitions', function () {
    $updater = new ProgramKerjaStatusUpdater();

    // PENDING -> DIAJUKAN
    expect($updater->canTransition(StatusApproval::PENDING, StatusApproval::DIAJUKAN))->toBeTrue();

    // DIAJUKAN -> DIAPPROVE_KEPALA_UNIT or DIREJECT_KEPALA_UNIT
    expect($updater->canTransition(StatusApproval::DIAJUKAN, StatusApproval::DIAPPROVE_KEPALA_UNIT))->toBeTrue()
        ->and($updater->canTransition(StatusApproval::DIAJUKAN, StatusApproval::DIREJECT_KEPALA_UNIT))->toBeTrue();

    // DIAPPROVE_KEPALA_UNIT -> DIAJUKAN_KE_PLH
    expect($updater->canTransition(StatusApproval::DIAPPROVE_KEPALA_UNIT, StatusApproval::DIAJUKAN_KE_PLH))->toBeTrue();

    // DIAJUKAN_KE_PLH -> DIAPPROVE_PLH or DIREJECT_PLH
    expect($updater->canTransition(StatusApproval::DIAJUKAN_KE_PLH, StatusApproval::DIAPPROVE_PLH))->toBeTrue()
        ->and($updater->canTransition(StatusApproval::DIAJUKAN_KE_PLH, StatusApproval::DIREJECT_PLH))->toBeTrue();
});

test('canTransition allows valid resubmit transitions after rejection', function () {
    $updater = new ProgramKerjaStatusUpdater();

    // DIREJECT_KEPALA_UNIT -> DIAJUKAN (normal resubmit)
    expect($updater->canTransition(StatusApproval::DIREJECT_KEPALA_UNIT, StatusApproval::DIAJUKAN))->toBeTrue();

    // DIREJECT_PLH -> DIAJUKAN (normal resubmit)
    expect($updater->canTransition(StatusApproval::DIREJECT_PLH, StatusApproval::DIAJUKAN))->toBeTrue();

    // DIREJECT_PLH -> DIAJUKAN_KE_PLH (fast-track resubmit for GA1/GA2)
    expect($updater->canTransition(StatusApproval::DIREJECT_PLH, StatusApproval::DIAJUKAN_KE_PLH))->toBeTrue();
});

test('canTransition strictly blocks invalid and backward transitions', function () {
    $updater = new ProgramKerjaStatusUpdater();

    // DIAJUKAN_KE_PLH -> DIAJUKAN is strictly prohibited
    expect($updater->canTransition(StatusApproval::DIAJUKAN_KE_PLH, StatusApproval::DIAJUKAN))->toBeFalse();

    // DIAPPROVE_PLH is terminal state (no transitions allowed)
    expect($updater->canTransition(StatusApproval::DIAPPROVE_PLH, StatusApproval::PENDING))->toBeFalse()
        ->and($updater->canTransition(StatusApproval::DIAPPROVE_PLH, StatusApproval::DIAJUKAN))->toBeFalse()
        ->and($updater->canTransition(StatusApproval::DIAPPROVE_PLH, StatusApproval::DIAPPROVE_KEPALA_UNIT))->toBeFalse();

    // Skipping stages
    expect($updater->canTransition(StatusApproval::PENDING, StatusApproval::DIAPPROVE_PLH))->toBeFalse()
        ->and($updater->canTransition(StatusApproval::PENDING, StatusApproval::DIAPPROVE_KEPALA_UNIT))->toBeFalse()
        ->and($updater->canTransition(StatusApproval::DIAPPROVE_KEPALA_UNIT, StatusApproval::DIAPPROVE_PLH))->toBeFalse();
});

test('assertCanTransition throws AuthorizationException when transition is not allowed', function () {
    $updater = new ProgramKerjaStatusUpdater();

    expect(fn() => $updater->assertCanTransition(StatusApproval::DIAJUKAN_KE_PLH, StatusApproval::DIAJUKAN))
        ->toThrow(AuthorizationException::class, 'Transisi status tidak valid: DIAJUKAN_KE_PLH → DIAJUKAN');

    expect(fn() => $updater->assertCanTransition(StatusApproval::DIAPPROVE_PLH, StatusApproval::PENDING))
        ->toThrow(AuthorizationException::class, 'Transisi status tidak valid: DIAPPROVE_PLH → PENDING');
});

test('payload generates correct status_changed_by based on actor role or forceChangedBy', function () {
    $updater = new ProgramKerjaStatusUpdater();

    // 1. Without actor or normal user -> 'Unit'
    $payloadNormal = $updater->payload(toStatus: StatusApproval::DIAJUKAN);
    expect($payloadNormal['status_changed_by'])->toBe('Unit');

    // 2. Mock Kepala Unit actor -> 'Kepala Unit'
    $actorKU = Mockery::mock(Authenticatable::class);
    $actorKU->shouldReceive('hasRole')->with('KEPALA_UNIT')->andReturn(true);
    $actorKU->shouldReceive('hasRole')->with('PLH')->andReturn(false);

    $payloadKU = $updater->payload(toStatus: StatusApproval::DIAPPROVE_KEPALA_UNIT, actor: $actorKU);
    expect($payloadKU['status_changed_by'])->toBe('Kepala Unit');

    // 3. Mock PLH actor -> 'PLH'
    $actorPLH = Mockery::mock(Authenticatable::class);
    $actorPLH->shouldReceive('hasRole')->with('KEPALA_UNIT')->andReturn(false);
    $actorPLH->shouldReceive('hasRole')->with('PLH')->andReturn(true);

    $payloadPLH = $updater->payload(toStatus: StatusApproval::DIAPPROVE_PLH, actor: $actorPLH);
    expect($payloadPLH['status_changed_by'])->toBe('PLH');

    // 4. Using forceChangedBy overrides actor
    $payloadForce = $updater->payload(toStatus: StatusApproval::DIAPPROVE_PLH, actor: null, forceChangedBy: 'PLH');
    expect($payloadForce['status_changed_by'])->toBe('PLH');
});

test('payload attaches timestamps and SLA only for milestone targets', function () {
    $updater = new ProgramKerjaStatusUpdater();
    Carbon::setTestNow('2026-08-14 10:00:00'); // Friday

    // Target DIAJUKAN -> stamps_diajukan + batas_waktu_diapprove (5 weekdays)
    $payloadDiajukan = $updater->payload(toStatus: StatusApproval::DIAJUKAN, phase: 'Diajukan');
    expect($payloadDiajukan)->toHaveKey('stamps_diajukan')
        ->and($payloadDiajukan)->toHaveKey('batas_waktu_diapprove')
        ->and($payloadDiajukan['status_phase'])->toBe('Diajukan')
        ->and($payloadDiajukan['stamps_diajukan']->format('Y-m-d H:i:s'))->toBe('2026-08-14 10:00:00')
        ->and($payloadDiajukan['batas_waktu_diapprove']->format('Y-m-d H:i:s'))->toBe('2026-08-21 10:00:00'); // Friday + 5 weekdays -> Friday next week

    // Target DIAPPROVE_KEPALA_UNIT -> stamps_diapprove_kepala_unit
    $payloadApproveKU = $updater->payload(toStatus: StatusApproval::DIAPPROVE_KEPALA_UNIT);
    expect($payloadApproveKU)->toHaveKey('stamps_diapprove_kepala_unit')
        ->and($payloadApproveKU)->not->toHaveKey('batas_waktu_diapprove')
        ->and($payloadApproveKU['stamps_diapprove_kepala_unit']->format('Y-m-d H:i:s'))->toBe('2026-08-14 10:00:00');

    // Target DIAPPROVE_PLH -> stamps_diapprove_plh
    $payloadApprovePLH = $updater->payload(toStatus: StatusApproval::DIAPPROVE_PLH);
    expect($payloadApprovePLH)->toHaveKey('stamps_diapprove_plh')
        ->and($payloadApprovePLH)->not->toHaveKey('batas_waktu_diapprove')
        ->and($payloadApprovePLH['stamps_diapprove_plh']->format('Y-m-d H:i:s'))->toBe('2026-08-14 10:00:00');

    // Target DIREJECT_KEPALA_UNIT, DIREJECT_PLH -> no milestone stamps; DIAJUKAN_KE_PLH -> stamps_diajukan_ke_plh
    $payloadRejectKU = $updater->payload(toStatus: StatusApproval::DIREJECT_KEPALA_UNIT);
    expect($payloadRejectKU)->not->toHaveKey('stamps_diajukan')
        ->and($payloadRejectKU)->not->toHaveKey('stamps_diapprove_kepala_unit')
        ->and($payloadRejectKU)->not->toHaveKey('stamps_diajukan_ke_plh')
        ->and($payloadRejectKU)->not->toHaveKey('stamps_diapprove_plh')
        ->and($payloadRejectKU)->not->toHaveKey('batas_waktu_diapprove');

    $payloadAjukanPLH = $updater->payload(toStatus: StatusApproval::DIAJUKAN_KE_PLH);
    expect($payloadAjukanPLH)->toHaveKey('stamps_diajukan_ke_plh')
        ->and($payloadAjukanPLH['stamps_diajukan_ke_plh']->format('Y-m-d H:i:s'))->toBe('2026-08-14 10:00:00')
        ->and($payloadAjukanPLH)->not->toHaveKey('stamps_diajukan')
        ->and($payloadAjukanPLH)->not->toHaveKey('stamps_diapprove_plh');

    Carbon::setTestNow(); // Reset test now
});

test('update method applies payload and validates transition on record', function () {
    $updater = new ProgramKerjaStatusUpdater();

    $record = new class {
        public ?StatusApproval $status_approval = StatusApproval::PENDING;
        public array $updatedWith = [];

        public function update(array $attributes): bool
        {
            $this->updatedWith = $attributes;
            $this->status_approval = $attributes['status_approval'];
            return true;
        }
    };

    // Valid update: PENDING -> DIAJUKAN
    $updater->update($record, StatusApproval::DIAJUKAN, phase: 'Diajukan');
    expect($record->status_approval)->toBe(StatusApproval::DIAJUKAN)
        ->and($record->updatedWith['status_phase'])->toBe('Diajukan')
        ->and($record->updatedWith['status_changed_by'])->toBe('Unit');

    // Invalid update: DIAJUKAN -> DIAPPROVE_PLH should throw exception
    expect(fn() => $updater->update($record, StatusApproval::DIAPPROVE_PLH))
        ->toThrow(AuthorizationException::class);
});
