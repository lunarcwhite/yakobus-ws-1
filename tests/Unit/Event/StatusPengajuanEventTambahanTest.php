<?php

use App\Enums\StatusPengajuanEventTambahan as Status;

test('event addition follows the agreed approval transitions', function () {
    expect(Status::DRAF->canTransitionTo(Status::MENUNGGU_KEPALA_UNIT))->toBeTrue()
        ->and(Status::MENUNGGU_KEPALA_UNIT->canTransitionTo(Status::MENUNGGU_ED))->toBeTrue()
        ->and(Status::MENUNGGU_ED->canTransitionTo(Status::DISETUJUI))->toBeTrue()
        ->and(Status::DITOLAK_ED->canTransitionTo(Status::MENUNGGU_KEPALA_UNIT))->toBeTrue()
        ->and(Status::DRAF->canTransitionTo(Status::DISETUJUI))->toBeFalse()
        ->and(Status::DITOLAK_ED->canTransitionTo(Status::MENUNGGU_ED))->toBeFalse()
        ->and(Status::DISETUJUI->canTransitionTo(Status::MENUNGGU_ED))->toBeFalse()
        ->and(Status::DIBATALKAN->canTransitionTo(Status::MENUNGGU_KEPALA_UNIT))->toBeFalse();
});
