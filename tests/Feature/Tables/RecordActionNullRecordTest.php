<?php

use App\Enums\StatusApprovalAnggaranTambahan;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\HonorNonEkskurRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanAnggaranTambahanRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanPencairanAnggaranRelationManager;
use App\Models\HonorNonEkskur;
use App\Models\PengajuanAnggaranTambahan;
use App\Models\PengajuanHonor;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Filament\Tables\Table;
use Tests\Fixtures\ReadableTableComponent;

if (! function_exists('nullRecordActionTable')) {
    function nullRecordActionTable(string $managerClass): Table
    {
        $manager = new $managerClass;
        $manager->ownerRecord = new TanggalPelaksanaanKegiatan;

        return $manager->table(Table::make(new ReadableTableComponent));
    }
}

if (! function_exists('nullRecordActionAllRolesUser')) {
    function nullRecordActionAllRolesUser(): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->setRelation('employee', null);
        $user->shouldReceive('hasRole')->andReturnTrue();
        $user->shouldReceive('organizationIds')->andReturn([]);

        return $user;
    }
}

it('hides honor edit, delete, and submit tooltip without a bound record', function () {
    $table = nullRecordActionTable(HonorNonEkskurRelationManager::class);

    expect($table->getAction('edit')->isVisible())->toBeFalse()
        ->and($table->getAction('delete')->isVisible())->toBeFalse()
        ->and($table->getAction('submit')->getTooltip())->toBeNull();
});

it('keeps honor edit and delete visibility driven by the bound record state', function () {
    $table = nullRecordActionTable(HonorNonEkskurRelationManager::class);

    $draft = (new HonorNonEkskur)->setRelation('pengajuanHonor', null);

    expect($table->getAction('edit')->getClone()->record($draft)->isVisible())->toBeTrue()
        ->and($table->getAction('delete')->getClone()->record($draft)->isVisible())->toBeTrue();

    $submittedHonor = (new PengajuanHonor)->setRawAttributes([
        'status_approval' => StatusApprovalProposal::DIAJUKAN->value,
        'submitted_at' => '2026-01-01 00:00:00',
    ]);
    $submitted = (new HonorNonEkskur)->setRelation('pengajuanHonor', $submittedHonor);

    expect($table->getAction('edit')->getClone()->record($submitted)->isVisible())->toBeFalse()
        ->and($table->getAction('delete')->getClone()->record($submitted)->isVisible())->toBeFalse();
});

it('keeps honor submit visible for a draft record when the manager is writable', function () {
    $this->actingAs(nullRecordActionAllRolesUser());

    $table = nullRecordActionTable(HonorNonEkskurRelationManager::class);
    $draft = (new HonorNonEkskur)->setRelation('pengajuanHonor', null);

    expect($table->getAction('submit')->getClone()->record($draft)->isVisible())->toBeTrue();
});

it('hides pencairan record actions and disables submit without a bound record', function () {
    $this->actingAs(nullRecordActionAllRolesUser());

    $table = nullRecordActionTable(PengajuanPencairanAnggaranRelationManager::class);

    expect($table->getAction('lihat_invoice')->isVisible())->toBeFalse()
        ->and($table->getAction('edit')->isVisible())->toBeFalse()
        ->and($table->getAction('koreksiTanggalPelaksanaan')->isVisible())->toBeFalse()
        ->and($table->getAction('delete')->isVisible())->toBeFalse()
        ->and($table->getAction('submit')->isVisible())->toBeFalse()
        ->and($table->getAction('submit')->isDisabled())->toBeTrue()
        ->and($table->getAction('submit')->getTooltip())->toBeNull()
        ->and($table->getAction('approve')->isVisible())->toBeFalse()
        ->and($table->getAction('reject')->isVisible())->toBeFalse();
});

it('keeps pencairan edit and delete visibility driven by the bound record status', function () {
    $table = nullRecordActionTable(PengajuanPencairanAnggaranRelationManager::class);

    $pending = (new PengajuanPencairanAnggaran)->setRawAttributes([
        'status_approval' => StatusApprovalPencairanAnggaran::PENDING->value,
    ]);

    expect($table->getAction('edit')->getClone()->record($pending)->isVisible())->toBeTrue()
        ->and($table->getAction('delete')->getClone()->record($pending)->isVisible())->toBeTrue();

    $noStatus = new PengajuanPencairanAnggaran;

    expect($table->getAction('edit')->getClone()->record($noStatus)->isVisible())->toBeFalse()
        ->and($table->getAction('delete')->getClone()->record($noStatus)->isVisible())->toBeFalse();
});

it('hides anggaran tambahan record actions and disables submit without a bound record', function () {
    $table = nullRecordActionTable(PengajuanAnggaranTambahanRelationManager::class);

    expect($table->getAction('lihat_invoice')->isVisible())->toBeFalse()
        ->and($table->getAction('edit')->isVisible())->toBeFalse()
        ->and($table->getAction('delete')->isVisible())->toBeFalse()
        ->and($table->getAction('submit')->isVisible())->toBeFalse()
        ->and($table->getAction('submit')->isDisabled())->toBeTrue()
        ->and($table->getAction('submit')->getTooltip())->toBeNull();
});

it('keeps anggaran tambahan edit visible for a pending record when the manager is writable', function () {
    $this->actingAs(nullRecordActionAllRolesUser());

    $table = nullRecordActionTable(PengajuanAnggaranTambahanRelationManager::class);
    $pending = (new PengajuanAnggaranTambahan)->setRawAttributes([
        'status_approval' => StatusApprovalAnggaranTambahan::PENDING->value,
    ]);

    expect($table->getAction('edit')->getClone()->record($pending)->isVisible())->toBeTrue();
});
