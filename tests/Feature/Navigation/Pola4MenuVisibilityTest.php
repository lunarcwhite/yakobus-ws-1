<?php

use App\Filament\Pages\Penjadwalan\DashboardPenjadwalan;
use App\Filament\Pages\Penjadwalan\KalenderAkademik;
use App\Models\User;
use Filament\Facades\Filament;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    session()->forget(['active_role', 'simulated_role', 'simulated_org_id']);
    $this->permissionProperty = new ReflectionProperty(DashboardPenjadwalan::class, 'pagePermissionKey');
    $this->previousPermission = $this->permissionProperty->getValue();
    $this->permissionProperty->setValue(null, 'View:DashboardPenjadwalan');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

afterEach(function () {
    $this->permissionProperty->setValue(null, $this->previousPermission);
});

test('pattern four menu visibility follows the active role while keeping direct page access', function (
    array $roles,
    ?string $activeRole,
    ?string $simulatedRole,
    bool $dashboardVisible,
    bool $educationVisible,
    bool $backgroundVisible,
) {
    $user = Mockery::mock(User::class)->makePartial();
    $user->setRelation('roles', collect($roles)->map(fn (string $role) => new Role([
        'name' => $role,
        'guard_name' => 'web',
    ])));
    $user->shouldReceive('can')->with('View:DashboardPenjadwalan')->andReturnTrue();
    $this->actingAs($user);
    session(['active_role' => $activeRole, 'simulated_role' => $simulatedRole]);

    $item = collect(Filament::getPanel('admin')->getNavigationItems())
        ->first(fn ($item) => $item->getLabel() === 'Cetak Rekap Latar Belakang');

    expect($item)->not->toBeNull()
        ->and($item->isVisible())->toBe($backgroundVisible)
        ->and(DashboardPenjadwalan::shouldRegisterNavigation())->toBe($dashboardVisible)
        ->and(KalenderAkademik::shouldRegisterNavigation())->toBe($educationVisible)
        ->and(DashboardPenjadwalan::canAccess())->toBeTrue()
        ->and(KalenderAkademik::canAccess())->toBeTrue();
})->with([
    'PIC' => [['PIC'], null, null, false, true, false],
    'Finance' => [['KEUANGAN'], null, null, true, false, false],
    'PIC Event unchanged' => [['PIC_EVENT'], null, null, true, true, true],
    'unit' => [['UNIT'], null, null, true, true, true],
    'combined Finance and unit' => [['KEUANGAN', 'UNIT'], null, null, true, true, true],
    'combined PIC and unit' => [['PIC', 'UNIT'], 'ALL', null, true, true, true],
    'focus Finance' => [['KEUANGAN', 'UNIT'], 'KEUANGAN', null, true, false, false],
    'focus PIC' => [['PIC', 'UNIT'], 'PIC', null, false, true, false],
    'simulate Finance' => [['SUPER_ADMIN'], null, 'KEUANGAN', true, false, false],
    'simulate PIC' => [['SUPER_ADMIN'], null, 'PIC', false, true, false],
]);

test('scheduling dashboard navigation retains its existing Shield permission check', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $user->setRelation('roles', collect([new Role(['name' => 'UNIT', 'guard_name' => 'web'])]));
    $user->shouldReceive('can')->with('View:DashboardPenjadwalan')->andReturnFalse();
    $this->actingAs($user);

    expect(DashboardPenjadwalan::shouldRegisterNavigation())->toBeFalse()
        ->and(DashboardPenjadwalan::canAccess())->toBeFalse();
});

test('guests do not receive the pattern four menu entries', function () {
    auth()->logout();
    $item = collect(Filament::getPanel('admin')->getNavigationItems())
        ->first(fn ($item) => $item->getLabel() === 'Cetak Rekap Latar Belakang');

    expect($item)->not->toBeNull()
        ->and($item->isVisible())->toBeFalse()
        ->and(DashboardPenjadwalan::shouldRegisterNavigation())->toBeFalse()
        ->and(KalenderAkademik::shouldRegisterNavigation())->toBeFalse();
});
