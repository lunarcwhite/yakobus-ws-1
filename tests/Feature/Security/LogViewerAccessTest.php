<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    // Setup users schema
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

    // Setup permission tables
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
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'UNIT', 'guard_name' => 'web']);
});

it('unauthenticated guest is redirected to login when accessing log viewer', function () {
    $response = $this->get('/admin/logs');

    $response->assertRedirect(route('login'));
});

it('non-super-admin users are redirected to admin with forbidden notification when accessing log viewer web UI', function () {
    $roles = ['KEPALA_UNIT', 'KEUANGAN', 'PIC', 'UNIT'];

    foreach ($roles as $roleName) {
        $user = User::create([
            'name' => "User {$roleName}",
            'email' => strtolower($roleName) . '@test.com',
            'password' => bcrypt('secret'),
        ]);
        $user->assignRole($roleName);

        $response = $this->actingAs($user)->get('/admin/logs');

        // Admin exception handler redirects unauthorized admin users to /admin
        $response->assertRedirect('/admin');
    }
});

it('super-admin user can access log viewer web UI successfully', function () {
    $superAdmin = User::create([
        'name' => 'Super Administrator',
        'email' => 'superadmin@test.com',
        'password' => bcrypt('secret'),
    ]);
    $superAdmin->assignRole('SUPER_ADMIN');

    $response = $this->actingAs($superAdmin)->get('/admin/logs');

    $response->assertSuccessful();
});

it('log viewer API endpoints are protected and only accessible by super-admin', function () {
    $picUser = User::create([
        'name' => 'PIC User',
        'email' => 'pic@test.com',
        'password' => bcrypt('secret'),
    ]);
    $picUser->assignRole('PIC');

    $superAdmin = User::create([
        'name' => 'Super Admin API',
        'email' => 'superadmin_api@test.com',
        'password' => bcrypt('secret'),
    ]);
    $superAdmin->assignRole('SUPER_ADMIN');

    // Guest API access
    $this->getJson('/admin/logs/api/logs')->assertUnauthorized();

    // Non-super-admin API access
    $this->actingAs($picUser)->getJson('/admin/logs/api/logs')->assertForbidden();

    // Super-admin API access
    $this->actingAs($superAdmin)->getJson('/admin/logs/api/logs')->assertSuccessful();
});

