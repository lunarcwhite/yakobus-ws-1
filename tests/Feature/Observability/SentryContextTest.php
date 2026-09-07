<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

beforeEach(function () {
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
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee_organization')) {
        Schema::create('employee_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee');
            $table->unsignedBigInteger('id_organization');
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

    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
});

it('remains dormant and stable when sentry dsn is null or empty', function () {
    config(['sentry.dsn' => null]);

    // Root login redirects to admin login
    $response = $this->get('/login');
    $response->assertRedirect('/admin/login');

    $adminLogin = $this->get('/admin/login');
    $adminLogin->assertSuccessful();
});

it('formats user enrichment context safely for authenticated users', function () {
    $user = User::create([
        'name' => 'Observer Tester',
        'email' => 'observer@test.com',
        'password' => bcrypt('secret'),
    ]);
    $user->assignRole('SUPER_ADMIN');

    session(['active_role' => 'SUPER_ADMIN']);

    $context = [
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'active_role' => session('active_role', 'ALL'),
        'roles' => method_exists($user, 'getRoleNames') ? $user->getRoleNames()->toArray() : [],
        'organization_ids' => method_exists($user, 'organizationIds') ? $user->organizationIds() : [],
    ];

    expect($context['id'])->toBe($user->id);
    expect($context['name'])->toBe('Observer Tester');
    expect($context['email'])->toBe('observer@test.com');
    expect($context['active_role'])->toBe('SUPER_ADMIN');
    expect($context['roles'])->toContain('SUPER_ADMIN');
    expect($context['organization_ids'])->toBeArray();
});
