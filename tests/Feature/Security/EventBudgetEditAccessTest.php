<?php

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\AnggaranProgramKerjaRelationManager;
use App\Models\AnggaranProgramKerja;
use App\Models\ApprovalProposal;
use App\Models\Employee;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Filament\Actions\EditAction;

beforeEach(function () {
    (require database_path('migrations/2025_11_06_063800_create_permission_tables.php'))->up();
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
});

test('super admin can edit event budget for every proposal status without employee or unit membership', function ($status) {
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasRole')->with('SUPER_ADMIN')->andReturn(true);
    $user->setRelation('employee', null);
    $user->shouldNotReceive('organizationIds');
    auth()->setUser($user);

    $event = new TanggalPelaksanaanKegiatan();
    $event->setRelation('programKerja', null);
    $proposal = $status === null ? null : new ApprovalProposal(['status_approved' => $status]);
    $event->setRelation('approvalProposal', $proposal);

    $manager = new AnggaranProgramKerjaRelationManager();
    $manager->ownerRecord = $event;

    expect($manager->isReadOnly())->toBeFalse();
    $action = EditAction::make()->record(new AnggaranProgramKerja());
    expect($manager->getDefaultActionAuthorizationResponse($action)->allowed())->toBeTrue();
})->with([null, ...StatusApprovalProposal::cases()]);

test('event budget keeps existing PIC and management proposal restrictions', function ($role, $ownsEvent, $sameUnit, $status, $readOnly) {
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => in_array($role, (array) $roles, true));
    $user->shouldReceive('organizationIds')->andReturn($sameUnit ? [10] : [20]);
    $user->setRelation('employee', (new Employee())->forceFill(['id' => 5]));
    auth()->setUser($user);

    $event = (new TanggalPelaksanaanKegiatan())->forceFill(['id_employee' => $ownsEvent ? 5 : 6]);
    $event->setRelation('programKerja', new ProgramKerja(['id_organization' => 10]));
    $event->setRelation('approvalProposal', $status === null ? null : new ApprovalProposal(['status_approved' => $status]));
    $manager = new AnggaranProgramKerjaRelationManager();
    $manager->ownerRecord = $event;

    expect($manager->isReadOnly())->toBe($readOnly);
    if ($readOnly) {
        expect($manager->getDefaultActionAuthorizationResponse(EditAction::make()->record(new AnggaranProgramKerja()))->denied())->toBeTrue();
    }
})->with([
    ['PIC', true, true, null, false],
    ['PIC_EVENT', true, true, StatusApprovalProposal::DIREJECT_FINANCE, false],
    ['PIC', true, true, StatusApprovalProposal::DIAJUKAN, true],
    ['PIC', true, true, StatusApprovalProposal::DIAPPROVE_FINANCE, true],
    ['PIC', false, true, null, true],
    ['MANAJEMEN', false, true, null, false],
    ['MANAJEMEN', false, true, StatusApprovalProposal::DIREJECT_KEPALA_UNIT, false],
    ['MANAJEMEN', false, true, StatusApprovalProposal::DIAPPROVE_FINANCE, true],
    ['MANAJEMEN', false, false, null, true],
    ['KEUANGAN', true, true, null, true],
]);

test('unauthenticated event budget access is read only', function () {
    auth()->forgetUser();
    expect((new AnggaranProgramKerjaRelationManager())->isReadOnly())->toBeTrue();
});
