<?php

use App\Enums\StatusApproval;
use App\Models\ProgramKerja;
use App\Models\User;
use App\Services\Event\PengajuanEventTambahanService;

test('unit can only submit for its own approved project', function () {
    $project = new ProgramKerja(['status_approval' => StatusApproval::DIAPPROVE_PLH, 'id_organization' => 7]);
    $actor = Mockery::mock(User::class)->makePartial();
    $actor->shouldReceive('hasRole')->with('UNIT')->andReturn(true);
    $actor->shouldReceive('organizationIds')->andReturn([7]);

    expect(app(PengajuanEventTambahanService::class)->canSubmit($actor, $project))->toBeTrue();
    $project->status_approval = StatusApproval::DIAJUKAN_KE_PLH;
    expect(app(PengajuanEventTambahanService::class)->canSubmit($actor, $project))->toBeFalse();
});
