<?php

use App\Models\Employee;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\User;
use App\Utils\Database\QueryUtils;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    // Setup SQLite In-Memory schema for User, Organization, Employee, and Pivots
    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->nullable();
            $table->string('nama_organization_full')->nullable();
            $table->string('kategori')->nullable();
            $table->decimal('anggaran_organization', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
            $table->unique(['id_user', 'id_organization']);
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('email')->nullable();
            $table->string('unit')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee_organization')) {
        Schema::create('employee_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
            $table->unique(['id_employee', 'id_organization']);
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
            $table->primary(['role_id', 'model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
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

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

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

    Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
});

test('User fillable attributes are clean without id_organization or level', function () {
    $user = new User();
    expect($user->getFillable())->toEqualCanonicalizing(['name', 'email', 'password']);
});

test('User organizations relation links via user_organization pivot table', function () {
    $org = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'Unit TK']));
    $user = User::create([
        'name' => 'Kepala TK',
        'email' => 'kepala.tk@test.com',
        'password' => bcrypt('secret'),
    ]);

    $user->organizations()->attach($org->id);

    expect($user->organizations()->count())->toBe(1)
        ->and($user->organizations->first()->id)->toBe($org->id)
        ->and($user->organizations->first()->nama_organization)->toBe('Unit TK');
});

test('User helper methods return correct organization information', function () {
    $org = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'Unit SD']));
    $user = User::create([
        'name' => 'Kepala SD',
        'email' => 'kepala.sd@test.com',
        'password' => bcrypt('secret'),
    ]);

    $user->organizations()->attach($org->id);

    // New helper API
    expect($user->organizationId())->toBe($org->id)
        ->and($user->organizationIds())->toEqualCanonicalizing([$org->id])
        ->and($user->defaultOrganization()?->id)->toBe($org->id)
        ->and($user->unitName())->toBe('Unit SD')
        // Legacy accessor bridge API
        ->and($user->id_organization)->toBe($org->id)
        ->and($user->organization?->nama_organization)->toBe('Unit SD');
});

test('User without organization returns null and empty array safely', function () {
    $user = User::create([
        'name' => 'User Standalone',
        'email' => 'standalone@test.com',
        'password' => bcrypt('secret'),
    ]);

    // New helper API
    expect($user->organizationId())->toBeNull()
        ->and($user->organizationIds())->toBe([])
        ->and($user->defaultOrganization())->toBeNull()
        ->and($user->unitName())->toBeNull()
        // Legacy accessor bridge API
        ->and($user->id_organization)->toBeNull()
        ->and($user->organization)->toBeNull();
});

test('Employee organizations relation links via employee_organization pivot table', function () {
    $org = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'Unit SMP']));
    $emp = Employee::create([
        'nama' => 'Guru SMP 1',
        'email' => 'guru.smp@test.com',
    ]);

    $emp->organizations()->attach($org->id);

    expect($emp->organizations()->count())->toBe(1)
        ->and($emp->organizations->first()->id)->toBe($org->id)
        ->and($emp->organizations->first()->nama_organization)->toBe('Unit SMP');
});

test('Organization bi-directional relations users and employees function properly', function () {
    $org = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'Unit SMA']));
    $user = User::create([
        'name' => 'Kepala SMA',
        'email' => 'kepala.sma@test.com',
        'password' => bcrypt('secret'),
    ]);
    $emp = Employee::create([
        'nama' => 'Guru SMA 1',
        'email' => 'guru.sma@test.com',
    ]);

    $user->organizations()->attach($org->id);
    $emp->organizations()->attach($org->id);

    expect($org->users()->count())->toBe(1)
        ->and($org->users->first()->id)->toBe($user->id)
        ->and($org->employees()->count())->toBe(1)
        ->and($org->employees->first()->id)->toBe($emp->id);
});

test('QueryUtils applyAccessControl scopes query by user pivot organization for KEPALA_UNIT', function () {
    $orgTK = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'TK']));
    $orgSD = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SD']));

    $userTK = User::create([
        'name' => 'Kepala Unit TK',
        'email' => 'ku.tk@test.com',
        'password' => bcrypt('secret'),
    ]);
    $userTK->organizations()->attach($orgTK->id);

    $role = Role::create(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    $userTK->assignRole($role);

    // Create program kerja for TK and SD
    $prokerTK = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker TK 1', 'id_organization' => $orgTK->id]));
    $prokerSD = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker SD 1', 'id_organization' => $orgSD->id]));

    Auth::login($userTK);

    $query = ProgramKerja::query();
    QueryUtils::applyAccessControl($query, null, false, true);
    $results = $query->get();

    expect($results->pluck('id')->all())->toContain($prokerTK->id)
        ->and($results->pluck('id')->all())->not->toContain($prokerSD->id);

    Auth::logout();
});

test('User helper methods fallback to employee organization when user_organization pivot is empty', function () {
    $org = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'Unit DC']));
    $user = User::create([
        'name' => 'Guru DC',
        'email' => 'guru.dc@test.com',
        'password' => bcrypt('secret'),
    ]);

    $emp = Employee::create([
        'nama' => 'Guru DC',
        'email' => 'guru.dc@test.com',
        'user_id' => $user->id,
        'unit' => 'Unit DC',
    ]);
    $emp->organizations()->attach($org->id);

    // Pivot user_organization is deliberately empty
    expect($user->organizations()->count())->toBe(0)
        // Fallback to employee organization
        ->and($user->organizationId())->toBe($org->id)
        ->and($user->organizationIds())->toEqualCanonicalizing([$org->id])
        ->and($user->defaultOrganization()?->id)->toBe($org->id)
        ->and($user->unitName())->toBe('Unit DC');
});

test('CreateUserForEmployee service synchronizes organization to user and employee pivots', function () {
    $org = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'Unit LII']));
    $emp = Employee::create([
        'nama' => 'Pegawai Inovasi',
        'email' => 'pegawai.lii@test.com',
        'unit' => 'Unit LII',
    ]);

    $service = new \App\Services\CreateUserForEmployee();
    $service->execute($emp->id);

    $emp->refresh();
    $user = $emp->user;

    expect($user)->not->toBeNull()
        ->and($user->organizations()->count())->toBe(1)
        ->and($user->organizations->first()->id)->toBe($org->id)
        ->and($emp->organizations()->count())->toBe(1)
        ->and($emp->organizations->first()->id)->toBe($org->id);
});

test('User and Employee models support singular organization relation for with and whereHas queries', function () {
    $org = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'Unit Eager']));
    $user = User::create([
        'name' => 'User Eager',
        'email' => 'eager@test.com',
        'password' => bcrypt('secret'),
    ]);
    $emp = Employee::create([
        'nama' => 'Employee Eager',
        'email' => 'eager.emp@test.com',
    ]);

    $user->organizations()->attach($org->id);
    $emp->organizations()->attach($org->id);

    // Eager loading with('organization') on User
    $loadedUser = User::with('organization')->find($user->id);
    expect($loadedUser)->not->toBeNull()
        ->and($loadedUser->relationLoaded('organization'))->toBeTrue();

    // Querying whereHas('organization') on User
    $userCount = User::whereHas('organization', fn($q) => $q->where('nama_organization', 'Unit Eager'))->count();
    expect($userCount)->toBe(1);

    // Eager loading with('organization') on Employee
    $loadedEmp = Employee::with('organization')->find($emp->id);
    expect($loadedEmp)->not->toBeNull()
        ->and($loadedEmp->relationLoaded('organization'))->toBeTrue();

    // Querying whereHas('organization') on Employee
    $empCount = Employee::whereHas('organization', fn($q) => $q->where('nama_organization', 'Unit Eager'))->count();
    expect($empCount)->toBe(1);
});


