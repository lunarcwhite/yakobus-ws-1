<?php

use App\Filament\Pages\MonitoringKeterlibatan\DashboardMonitoring;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\TahunPelajaran;
use App\Models\User;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Model::unguard();
    Cache::flush();

    if (!Schema::hasTable('activity_log')) {
        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->string('log_name')->nullable();
            $table->text('description')->nullable();
            $table->nullableMorphs('subject', 'subject');
            $table->nullableMorphs('causer', 'causer');
            $table->json('properties')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->string('event')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('permissions')) {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('model_has_permissions')) {
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('role_has_permissions')) {
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
        });
    }

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_tampilkan')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_organization');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('nama_lengkap')->nullable();
            $table->string('unit')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee_organization')) {
        Schema::create('employee_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee');
            $table->unsignedBigInteger('id_organization');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    Gate::before(fn () => true);
});

function getOrgFilterSelect(DashboardMonitoring $page): Select
{
    $form = $page->getFiltersForm();
    $components = $form->getFlatComponents(withHidden: true);

    foreach ($components as $component) {
        if ($component instanceof Select && $component->getName() === 'id_organization') {
            return $component;
        }
    }

    throw new RuntimeException('id_organization Select component not found.');
}

it('preselects the unit name and disables the filter for a single-unit KEPALA_UNIT account', function () {
    Role::findOrCreate('KEPALA_UNIT');
    $orgSma = Organization::create(['nama_organization' => 'SMA Yakobus', 'is_active' => true, 'is_tampilkan' => true]);
    Organization::create(['nama_organization' => 'SMP Yakobus', 'is_active' => true, 'is_tampilkan' => true]);

    $user = User::create(['name' => 'Kepala SMA', 'email' => 'kepala-sma@test.com']);
    $user->assignRole('KEPALA_UNIT');
    $user->organizations()->attach($orgSma->id, ['is_default' => true]);
    Employee::create(['user_id' => $user->id, 'nama_lengkap' => 'Kepala SMA']);

    Auth::login($user);

    $component = Livewire::test(DashboardMonitoring::class)
        ->assertSet('filters.id_organization', [(string) $orgSma->id]);

    $select = getOrgFilterSelect($component->instance());

    expect($select->getOptions())->toBe([$orgSma->id => 'SMA Yakobus'])
        ->and($select->isDisabled())->toBeTrue();
});

it('preselects the unit name and disables the filter for a single-unit UNIT account without an employee row', function () {
    Role::findOrCreate('UNIT');
    $orgSmp = Organization::create(['nama_organization' => 'SMP Yakobus', 'is_active' => true, 'is_tampilkan' => true]);
    Organization::create(['nama_organization' => 'SD Yakobus', 'is_active' => true, 'is_tampilkan' => true]);

    $user = User::create(['name' => 'Akun Unit SMP', 'email' => 'unit-smp@test.com']);
    $user->assignRole('UNIT');
    $user->organizations()->attach($orgSmp->id, ['is_default' => true]);

    Auth::login($user);

    $component = Livewire::test(DashboardMonitoring::class)
        ->assertSet('filters.id_organization', [(string) $orgSmp->id]);

    $select = getOrgFilterSelect($component->instance());

    expect($select->getOptions())->toBe([$orgSmp->id => 'SMP Yakobus'])
        ->and($select->isDisabled())->toBeTrue();
});

it('restores the unit filter when an empty or unauthorized org list is stored in session for KEPALA_UNIT', function () {
    Role::findOrCreate('KEPALA_UNIT');
    $orgSma = Organization::create(['nama_organization' => 'SMA Yakobus', 'is_active' => true, 'is_tampilkan' => true]);
    $orgOther = Organization::create(['nama_organization' => 'TK Yakobus', 'is_active' => true, 'is_tampilkan' => true]);

    $user = User::create(['name' => 'Kepala SMA', 'email' => 'kepala-session@test.com']);
    $user->assignRole('KEPALA_UNIT');
    $user->organizations()->attach($orgSma->id, ['is_default' => true]);

    Auth::login($user);

    $page = new DashboardMonitoring;
    $sessionKey = $page->getFiltersSessionKey();
    session()->put($sessionKey, ['id_organization' => []]);

    Livewire::test(DashboardMonitoring::class)
        ->assertSet('filters.id_organization', [(string) $orgSma->id]);

    session()->put($sessionKey, ['id_organization' => [(string) $orgOther->id]]);

    Livewire::test(DashboardMonitoring::class)
        ->assertSet('filters.id_organization', [(string) $orgSma->id]);
});

it('preselects all owned units and keeps the filter enabled for a multi-unit KEPALA_UNIT account', function () {
    Role::findOrCreate('KEPALA_UNIT');
    $orgSd = Organization::create(['nama_organization' => 'SD Yakobus', 'is_active' => true, 'is_tampilkan' => true]);
    $orgTk = Organization::create(['nama_organization' => 'TK Yakobus', 'is_active' => true, 'is_tampilkan' => true]);
    Organization::create(['nama_organization' => 'SMA Yakobus', 'is_active' => true, 'is_tampilkan' => true]);

    $user = User::create(['name' => 'Kepala TK-SD', 'email' => 'kepala-tksd@test.com']);
    $user->assignRole('KEPALA_UNIT');
    $user->organizations()->attach($orgSd->id, ['is_default' => true]);
    $user->organizations()->attach($orgTk->id, ['is_default' => false]);

    Auth::login($user);

    $component = Livewire::test(DashboardMonitoring::class)
        ->assertSet('filters.id_organization', [(string) $orgSd->id, (string) $orgTk->id]);

    $select = getOrgFilterSelect($component->instance());

    expect($select->getOptions())->toBe([
        $orgSd->id => 'SD Yakobus',
        $orgTk->id => 'TK Yakobus',
    ])->and($select->isDisabled())->toBeFalse();
});

it('keeps all units selectable with empty default for SUPER_ADMIN', function () {
    Role::findOrCreate('SUPER_ADMIN');
    $orgSd = Organization::create(['nama_organization' => 'SD Yakobus', 'is_active' => true, 'is_tampilkan' => true]);
    $orgSma = Organization::create(['nama_organization' => 'SMA Yakobus', 'is_active' => true, 'is_tampilkan' => true]);

    $user = User::create(['name' => 'Super Admin', 'email' => 'admin@test.com']);
    $user->assignRole('SUPER_ADMIN');

    Auth::login($user);

    $component = Livewire::test(DashboardMonitoring::class)
        ->assertSet('filters.id_organization', []);

    $select = getOrgFilterSelect($component->instance());

    expect($select->getOptions())->toBe([
        $orgSd->id => 'SD Yakobus',
        $orgSma->id => 'SMA Yakobus',
    ])->and($select->isDisabled())->toBeFalse();
});

it('keeps the sticky filter wrapper below open page header action dropdowns', function () {
    Role::findOrCreate('SUPER_ADMIN');
    $user = User::create(['name' => 'Super Admin', 'email' => 'admin-zindex@test.com']);
    $user->assignRole('SUPER_ADMIN');
    Auth::login($user);

    $html = Livewire::test(DashboardMonitoring::class)->html();
    $themeCss = view('filament.components.page-header-actions-theme')->render();

    expect($html)
        ->toContain('id="sticky-filter-wrapper"')
        ->toContain('z-index: 15;')
        ->toContain('z-index: 40 !important;')
        ->and($themeCss)
        ->toContain('.fi-header:has(.fi-dropdown-panel:not([style*="display: none"]))')
        ->toContain('z-index: 50;');
});

