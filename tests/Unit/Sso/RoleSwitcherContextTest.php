<?php

use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\User;
use App\Utils\Database\QueryUtils;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

uses(Tests\TestCase::class);

beforeEach(function () {
    Model::unguard();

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
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->nullable();
            $table->string('deskripsi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
});

it('tests user active role helpers with multi-role', function () {
    $user = User::create([
        'name' => 'Multi Role User',
        'email' => 'multi@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole(['KEPALA_UNIT', 'PIC']);

    expect($user->isMultiRole())->toBeTrue();
    expect($user->getAvailableRoles())->toHaveCount(2);

    // Default: session kosong -> mode ALL
    session()->forget('active_role');
    expect($user->currentActiveRole())->toBeNull();
    expect($user->hasActiveRole('KEPALA_UNIT'))->toBeTrue();
    expect($user->hasActiveRole('PIC'))->toBeTrue();

    // Switch ke PIC
    session(['active_role' => 'PIC']);
    expect($user->currentActiveRole())->toBe('PIC');
    expect($user->hasActiveRole('PIC'))->toBeTrue();
    expect($user->hasActiveRole('KEPALA_UNIT'))->toBeFalse();

    // Switch ke KEPALA_UNIT
    session(['active_role' => 'KEPALA_UNIT']);
    expect($user->currentActiveRole())->toBe('KEPALA_UNIT');
    expect($user->hasActiveRole('KEPALA_UNIT'))->toBeTrue();
    expect($user->hasActiveRole('PIC'))->toBeFalse();
});

it('tests super admin simulation mode with query utils scoping', function () {
    $orgSmp = Organization::create(['nama_organization' => 'SMP']);
    $orgSma = Organization::create(['nama_organization' => 'SMA']);

    $admin = User::create([
        'name' => 'Super Admin',
        'email' => 'admin@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $admin->assignRole('SUPER_ADMIN');

    Auth::login($admin);

    // Tanpa simulasi: Super Admin lolos semua filter
    session()->forget(['simulated_role', 'simulated_org_id']);
    $baseQuery = ProgramKerja::query();
    $scopedQuery = QueryUtils::applyAccessControl($baseQuery);
    expect($scopedQuery)->toBe($baseQuery);

    // Aktifkan simulasi sebagai Kepala Unit SMP
    session([
        'simulated_role' => 'KEPALA_UNIT',
        'simulated_org_id' => $orgSmp->id,
    ]);

    expect($admin->currentActiveRole())->toBe('KEPALA_UNIT');
    expect($admin->hasActiveRole('KEPALA_UNIT'))->toBeTrue();
    expect($admin->hasActiveRole('SUPER_ADMIN'))->toBeFalse();

    $simQuery = QueryUtils::applyAccessControl(ProgramKerja::query());
    $sql = $simQuery->toSql();

    expect($sql)->toContain('id_organization');
});

it('renders livewire role switcher dropdown without multiple root elements exception', function () {
    $user = User::create([
        'name' => 'Multi Role User',
        'email' => 'multi_livewire@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole(['KEPALA_UNIT', 'PIC']);

    Auth::login($user);

    \Livewire\Livewire::test(\App\Livewire\Topbar\RoleSwitcherDropdown::class)
        ->assertStatus(200)
        ->assertSee('Semua Peran');
});

it('tests super admin simulation with specific organization and reset via livewire', function () {
    $orgSmp = Organization::create(['nama_organization' => 'SMP']);

    $admin = User::create([
        'name' => 'Admin Test',
        'email' => 'admin_sim@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $admin->assignRole('SUPER_ADMIN');

    Auth::login($admin);

    \Livewire\Livewire::test(\App\Livewire\Topbar\RoleSwitcherDropdown::class)
        ->set('selectedSimulatedOrgId', $orgSmp->id)
        ->call('simulateRole', 'KEPALA_UNIT', $orgSmp->id);

    expect(session('simulated_role'))->toBe('KEPALA_UNIT');
    expect(session('simulated_org_id'))->toBe($orgSmp->id);

    \Livewire\Livewire::test(\App\Livewire\Topbar\RoleSwitcherDropdown::class)
        ->assertSee('🧪 Simulasi:')
        ->assertSee('KEPALA_UNIT')
        ->assertSee('(SMP)')
        ->call('resetSimulation');

    expect(session()->has('simulated_role'))->toBeFalse();
    expect(session()->has('simulated_org_id'))->toBeFalse();
});

it('tests quick user search and impersonation flow in livewire', function () {
    $targetUser = User::create([
        'name' => 'Guru Matematika',
        'email' => 'guru.math@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $targetUser->assignRole('PIC');

    $admin = User::create([
        'name' => 'Super Admin Real',
        'email' => 'real_admin@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $admin->assignRole('SUPER_ADMIN');

    Auth::login($admin);

    // Search user
    \Livewire\Livewire::test(\App\Livewire\Topbar\RoleSwitcherDropdown::class)
        ->set('searchUser', 'Guru')
        ->assertSee('Guru Matematika')
        ->assertSee('guru.math@yakobus.sch.id')
        ->call('impersonateUser', $targetUser->id);

    // Verifikasi sesi impersonasi
    expect(Auth::id())->toBe($targetUser->id);
    expect(session('impersonator_id'))->toBe($admin->id);
    expect(session('impersonator_name'))->toBe('Super Admin Real');

    // Komponen saat sedang impersonating menampilkan banner
    \Livewire\Livewire::test(\App\Livewire\Topbar\RoleSwitcherDropdown::class)
        ->assertSee('Mode Impersonasi:')
        ->assertSee('Guru Matematika')
        ->assertSee('Kembali ke Super Admin Real')
        ->call('stopImpersonation');

    // Verifikasi sesi kembali ke admin
    expect(Auth::id())->toBe($admin->id);
    expect(session()->has('impersonator_id'))->toBeFalse();
});


