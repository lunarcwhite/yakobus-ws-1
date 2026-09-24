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

    if (!Schema::hasTable('permissions')) {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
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
            $table->string('nama_organization')->nullable();
            $table->string('deskripsi')->nullable();
            $table->string('kategori')->nullable();
            $table->timestamps();
        });
    } elseif (!Schema::hasColumn('organization', 'kategori')) {
        Schema::table('organization', function (Blueprint $table) {
            $table->string('kategori')->nullable();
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

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_bidang')->nullable();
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
    Role::firstOrCreate(['name' => 'PIC_LINIMASA', 'guard_name' => 'web']);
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

it('renders livewire role switcher dropdown without multiple root elements exception and displays formatted labels while hiding internal roles like PIC_LINIMASA', function () {
    expect(User::getRoleLabel('PIC'))->toBe('PIC Project');
    expect(User::getRoleLabel('PIC_EVENT'))->toBe('PIC Event');
    expect(User::getRoleLabel('KEPALA_UNIT'))->toBe('Kepala Unit');
    expect(User::getRoleLabel('SUPER_ADMIN'))->toBe('Super Admin');
    expect(User::hiddenRolesFromSwitcher())->toContain('PIC_LINIMASA');

    $user = User::create([
        'name' => 'Multi Role User',
        'email' => 'multi_livewire@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole(['KEPALA_UNIT', 'PIC', 'PIC_LINIMASA']);

    expect($user->getAvailableRoles())->toHaveCount(3);
    expect($user->getSwitchableRoles())->toHaveCount(2);
    expect($user->getSwitchableRoles())->not->toContain('PIC_LINIMASA');

    Auth::login($user);

    \Livewire\Livewire::test(\App\Livewire\Topbar\RoleSwitcherDropdown::class)
        ->assertStatus(200)
        ->assertSee('Semua Peran')
        ->assertSee('PIC Project')
        ->assertSee('Kepala Unit')
        ->assertDontSee('PIC Linimasa')
        ->call('switchRole', 'PIC_LINIMASA');

    expect(session()->has('active_role'))->toBeFalse();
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
        ->assertSee('Kepala Unit')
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

it('prevents nested impersonation and impersonating another super admin', function () {
    $admin1 = User::create([
        'name' => 'Admin Utama',
        'email' => 'admin1@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $admin1->assignRole('SUPER_ADMIN');

    $admin2 = User::create([
        'name' => 'Admin Kedua',
        'email' => 'admin2@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $admin2->assignRole('SUPER_ADMIN');

    $userNormal = User::create([
        'name' => 'Staf Biasa',
        'email' => 'staf@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $userNormal->assignRole('PIC');

    Auth::login($admin1);

    // 1. Coba impersonate sesama SUPER_ADMIN -> harus ditolak
    \Livewire\Livewire::test(\App\Livewire\Topbar\RoleSwitcherDropdown::class)
        ->call('impersonateUser', $admin2->id);

    expect(Auth::id())->toBe($admin1->id);
    expect(session()->has('impersonator_id'))->toBeFalse();

    // 2. Impersonate user biasa
    \Livewire\Livewire::test(\App\Livewire\Topbar\RoleSwitcherDropdown::class)
        ->call('impersonateUser', $userNormal->id);

    expect(Auth::id())->toBe($userNormal->id);
    expect(session('impersonator_id'))->toBe($admin1->id);

    // 3. Coba nested impersonation saat sedang dalam mode impersonasi -> harus ditolak
    \Livewire\Livewire::test(\App\Livewire\Topbar\RoleSwitcherDropdown::class)
        ->call('impersonateUser', $admin2->id);

    // Tetap pada userNormal, impersonator_id tidak tertimpa
    expect(Auth::id())->toBe($userNormal->id);
    expect(session('impersonator_id'))->toBe($admin1->id);
});

it('records impersonated_by metadata in activity log during active impersonation', function () {
    $admin = User::create([
        'name' => 'Super Admin Logger',
        'email' => 'logger_admin@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $admin->assignRole('SUPER_ADMIN');

    $picUser = User::create([
        'name' => 'PIC Project Target',
        'email' => 'pic_target@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $picUser->assignRole('PIC');

    Auth::login($picUser);
    session([
        'impersonator_id' => $admin->id,
        'impersonator_name' => $admin->name,
    ]);

    // Lakukan operasi database pada Organization
    $org = Organization::create([
        'nama_organization' => 'Unit Uji Impersonasi',
    ]);

    $transformer = new \App\Services\ActivityLog\Transformers\BaseActivityTransformer();
    $activity = $transformer->transformAndLog($org, 'created', [], ['nama_organization' => 'Unit Uji Impersonasi']);

    expect($activity)->not->toBeNull();
    expect($activity->properties['impersonated_by'])->toBe($admin->id);
    expect($activity->properties['impersonator_name'])->toBe('Super Admin Logger');
});

it('dynamically adapts menus and role-based action buttons when switching roles or simulating', function () {
    $user = User::create([
        'name' => 'Kepala Unit and PIC User',
        'email' => 'ku_pic_menu@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole(['KEPALA_UNIT', 'PIC']);

    Auth::login($user);

    // 1. Default (Mode ALL) -> Memiliki KEPALA_UNIT di database
    session()->forget('active_role');
    expect($user->hasRole('KEPALA_UNIT'))->toBeTrue();
    expect($user->hasRole('PIC'))->toBeTrue();
    expect($user->hasAnyRole(['KEPALA_UNIT', 'PLH']))->toBeTrue();
    expect(\App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource::shouldRegisterNavigation())->toBeTrue();

    // 2. User beralih ke fokus peran PIC
    session(['active_role' => 'PIC']);
    expect($user->hasRole('PIC'))->toBeTrue();
    expect($user->hasRole('KEPALA_UNIT'))->toBeFalse();
    expect($user->hasAnyRole(['KEPALA_UNIT', 'PLH']))->toBeFalse();
    // Menu Approval Program Kerja (khusus Kepala Unit) harus tersembunyi
    expect(\App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource::shouldRegisterNavigation())->toBeFalse();

    // 3. User beralih kembali ke fokus peran KEPALA_UNIT
    session(['active_role' => 'KEPALA_UNIT']);
    expect($user->hasRole('KEPALA_UNIT'))->toBeTrue();
    expect($user->hasRole('PIC'))->toBeFalse();
    // Menu Approval Program Kerja harus muncul kembali
    expect(\App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource::shouldRegisterNavigation())->toBeTrue();

    // 4. Super Admin simulasi peran
    $admin = User::create([
        'name' => 'Admin Simulasi Menu',
        'email' => 'admin_sim_menu@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $admin->assignRole('SUPER_ADMIN');
    Auth::login($admin);

    // Saat normal: Super Admin
    session()->forget('simulated_role');
    expect($admin->hasRole('SUPER_ADMIN'))->toBeTrue();
    expect($admin->hasRole('KEPALA_UNIT'))->toBeFalse();
    expect(\App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource::shouldRegisterNavigation())->toBeTrue();

    // Saat simulasi KEPALA_UNIT:
    session(['simulated_role' => 'KEPALA_UNIT']);
    expect($admin->hasRole('KEPALA_UNIT'))->toBeTrue();
    expect($admin->hasRole('SUPER_ADMIN'))->toBeFalse();
    // Super Admin tetap bisa mengakses menu KEPALA_UNIT
    expect(\App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource::shouldRegisterNavigation())->toBeTrue();

    // Saat simulasi PIC:
    session(['simulated_role' => 'PIC']);
    expect($admin->hasRole('PIC'))->toBeTrue();
    expect($admin->hasRole('KEPALA_UNIT'))->toBeFalse();
    expect($admin->hasRole('SUPER_ADMIN'))->toBeFalse();
    // Menu Kepala Unit harus tersembunyi bagi simulasi PIC
    expect(\App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource::shouldRegisterNavigation())->toBeFalse();
});

it('synchronizes password hash in session during impersonation and stop to avoid AuthenticateSession logout', function () {
    $admin = User::create([
        'name' => 'Admin Impersonator',
        'email' => 'admin_impersonator@yakobus.sch.id',
        'password' => bcrypt('admin_secret_123'),
    ]);
    $admin->assignRole('SUPER_ADMIN');

    $targetUser = User::create([
        'name' => 'Target Guru',
        'email' => 'target_guru@yakobus.sch.id',
        'password' => bcrypt('guru_secret_456'),
    ]);
    $targetUser->assignRole('PIC');

    Auth::login($admin);
    $guard = Auth::getDefaultDriver();
    session()->put("password_hash_{$guard}", $admin->getAuthPassword());
    session()->put('password_hash_web', $admin->getAuthPassword());

    // 1. Lakukan impersonasi via Livewire
    \Livewire\Livewire::test(\App\Livewire\Topbar\RoleSwitcherDropdown::class)
        ->call('impersonateUser', $targetUser->id);

    // Password hash session harus tersinkronisasi ke password hash target
    expect(Auth::id())->toBe($targetUser->id);
    expect(session("password_hash_{$guard}"))->toBe($targetUser->getAuthPassword());
    expect(session('password_hash_web'))->toBe($targetUser->getAuthPassword());

    // Uji dengan middleware AuthenticateSession
    $middleware = app(\Illuminate\Session\Middleware\AuthenticateSession::class);
    $request = \Illuminate\Http\Request::create('/admin', 'GET');
    $request->setLaravelSession(app('session')->driver());
    $request->setUserResolver(fn() => Auth::user());

    $response = $middleware->handle($request, fn($req) => 'OK');
    expect($response)->toBe('OK');

    // 2. Berhenti impersonasi via Livewire
    \Livewire\Livewire::test(\App\Livewire\Topbar\RoleSwitcherDropdown::class)
        ->call('stopImpersonation');

    // Password hash session harus dikembalikan ke password hash admin
    expect(Auth::id())->toBe($admin->id);
    expect(session("password_hash_{$guard}"))->toBe($admin->getAuthPassword());
    expect(session('password_hash_web'))->toBe($admin->getAuthPassword());

    // Uji kembali dengan middleware AuthenticateSession
    $request2 = \Illuminate\Http\Request::create('/admin', 'GET');
    $request2->setLaravelSession(app('session')->driver());
    $request2->setUserResolver(fn() => Auth::user());

    $response2 = $middleware->handle($request2, fn($req) => 'OK');
    expect($response2)->toBe('OK');
});

it('grants global gate bypass to super admin in default mode but respects simulation mode', function () {
    $admin = User::create([
        'name' => 'Gate Admin',
        'email' => 'gate_admin@yakobus.sch.id',
        'password' => bcrypt('secret'),
    ]);
    $admin->assignRole('SUPER_ADMIN');

    $regular = User::create([
        'name' => 'Regular User',
        'email' => 'regular@yakobus.sch.id',
        'password' => bcrypt('secret'),
    ]);
    $regular->assignRole('PIC');

    // 1. Regular user has no permission for arbitrary/policy abilities
    session()->forget(['active_role', 'simulated_role']);
    expect(\Illuminate\Support\Facades\Gate::forUser($regular)->allows('ViewAny:RealisasiAnggaran'))->toBeFalse();

    // 2. Super Admin in default mode (no simulation) gets global gate bypass
    expect(\Illuminate\Support\Facades\Gate::forUser($admin)->allows('ViewAny:RealisasiAnggaran'))->toBeTrue();
    expect(\Illuminate\Support\Facades\Gate::forUser($admin)->allows('AnyArbitraryAbility'))->toBeTrue();

    // 3. Super Admin simulating another role (e.g. PIC) loses Super Admin gate bypass
    session(['simulated_role' => 'PIC']);
    expect(\Illuminate\Support\Facades\Gate::forUser($admin)->allows('AnyArbitraryAbility'))->toBeFalse();

    // 4. Resetting simulation restores Super Admin gate bypass
    session()->forget('simulated_role');
    expect(\Illuminate\Support\Facades\Gate::forUser($admin)->allows('ViewAny:RealisasiAnggaran'))->toBeTrue();
});

it('ensures menus do not disappear in mode ALL (Semua Peran) when user has multi-role combining MANAJEMEN and KEPALA_UNIT', function () {
    Role::firstOrCreate(['name' => 'MANAJEMEN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PURCHASING', 'guard_name' => 'web']);

    $user = User::create([
        'name' => 'Kepala Unit and Manajemen User',
        'email' => 'multi_role_mgr@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole(['KEPALA_UNIT', 'MANAJEMEN']);

    Auth::login($user);

    // 1. Default (Mode ALL / Semua Peran)
    session()->forget('active_role');
    expect($user->currentActiveRole())->toBeNull();
    expect($user->hasRole('KEPALA_UNIT'))->toBeTrue();
    expect($user->hasRole('MANAJEMEN'))->toBeTrue();

    // Menu Budget Project (AnggaranProgramKerja) & Project (ProgramKerja) MUST NOT DISAPPEAR in mode ALL
    expect(\App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource::shouldRegisterNavigation())->toBeTrue();
    expect(\App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::shouldRegisterNavigation())->toBeTrue();
    expect(\App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::shouldRegisterNavigation())->toBeTrue();
    expect(\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::shouldRegisterNavigation())->toBeTrue();

    // 2. User switches to MANAJEMEN role focus
    session(['active_role' => 'MANAJEMEN']);
    expect($user->currentActiveRole())->toBe('MANAJEMEN');
    expect($user->hasRole('MANAJEMEN'))->toBeTrue();
    expect($user->hasRole('KEPALA_UNIT'))->toBeFalse();

    // In MANAJEMEN focus, RKT design & budget menus are hidden according to management bypass workflow
    expect(\App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource::shouldRegisterNavigation())->toBeFalse();
    expect(\App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::shouldRegisterNavigation())->toBeFalse();
    // But Perencanaan Event is accessible by MANAJEMEN
    expect(\App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::shouldRegisterNavigation())->toBeTrue();

    // 3. User switches to KEPALA_UNIT role focus
    session(['active_role' => 'KEPALA_UNIT']);
    expect($user->currentActiveRole())->toBe('KEPALA_UNIT');
    expect($user->hasRole('KEPALA_UNIT'))->toBeTrue();
    expect($user->hasRole('MANAJEMEN'))->toBeFalse();

    // In KEPALA_UNIT focus, RKT design & budget menus appear
    expect(\App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource::shouldRegisterNavigation())->toBeTrue();
    expect(\App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::shouldRegisterNavigation())->toBeTrue();
    expect(\App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::shouldRegisterNavigation())->toBeTrue();

    // 4. Pure MANAJEMEN user has RKT menus hidden even in default mode
    $pureManajemen = User::create([
        'name' => 'Pure Manajemen',
        'email' => 'pure_mgr@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $pureManajemen->assignRole('MANAJEMEN');
    Auth::login($pureManajemen);
    session()->forget('active_role');

    expect(\App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource::shouldRegisterNavigation())->toBeFalse();
    expect(\App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::shouldRegisterNavigation())->toBeFalse();
    expect(\App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::shouldRegisterNavigation())->toBeTrue();

    // 5. Super Admin in default mode can see ApprovalHonorKepalaUnit
    $superAdmin = User::create([
        'name' => 'Super Admin Test',
        'email' => 'super_admin_test@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $superAdmin->assignRole('SUPER_ADMIN');
    Auth::login($superAdmin);
    session()->forget(['active_role', 'simulated_role']);

    expect(\App\Filament\Pages\Honor\ApprovalHonorKepalaUnit::shouldRegisterNavigation())->toBeTrue();

    // 6. Multi-unit test on KelasResource
    $pendidikanOrg = \App\Models\Organization::create([
        'nama_organization' => 'SMP Yakobus',
        'kategori' => \App\Enums\KategoriOrganization::Pendidikan->value,
    ]);
    $nonPendidikanOrg = \App\Models\Organization::create([
        'nama_organization' => 'Yayasan Yakobus',
        'kategori' => \App\Enums\KategoriOrganization::NonPendidikan->value,
    ]);

    $guru = User::create([
        'name' => 'Guru Multi Unit',
        'email' => 'guru_multi@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $guru->assignRole('KEPALA_UNIT');

    // Attach non-pendidikan first, then pendidikan second
    $guru->organizations()->attach($nonPendidikanOrg->id);
    $guru->organizations()->attach($pendidikanOrg->id);

    Auth::login($guru);
    session()->forget('active_role');

    // Must be true because guru belongs to a Pendidikan organization
    expect(\App\Filament\Resources\Kelas\KelasResource::shouldRegisterNavigation())->toBeTrue();
});





