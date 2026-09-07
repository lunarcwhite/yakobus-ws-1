<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    // Setup users schema if not present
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

    // Setup permission tables if not present
    if (!Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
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

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('model_has_permissions')) {
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('role_has_permissions')) {
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
        });
    }

    // Pulse tables schema for in-memory testing
    if (!Schema::hasTable('pulse_values')) {
        Schema::create('pulse_values', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('timestamp');
            $table->string('type');
            $table->mediumText('key');
            $table->char('key_hash', 16)->nullable();
            $table->mediumText('value');
            $table->index('timestamp');
            $table->index('type');
            $table->index('key_hash');
        });
    }

    if (!Schema::hasTable('pulse_entries')) {
        Schema::create('pulse_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('timestamp');
            $table->string('type');
            $table->mediumText('key');
            $table->char('key_hash', 16)->nullable();
            $table->bigInteger('value')->nullable();
            $table->index('timestamp');
            $table->index('type');
            $table->index('key_hash');
        });
    }

    if (!Schema::hasTable('pulse_aggregates')) {
        Schema::create('pulse_aggregates', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('bucket');
            $table->unsignedMediumInteger('period');
            $table->string('type');
            $table->mediumText('key');
            $table->char('key_hash', 16)->nullable();
            $table->string('aggregate');
            $table->decimal('value', 20, 2);
            $table->unsignedInteger('count')->nullable();
            $table->unique(['bucket', 'period', 'type', 'aggregate', 'key_hash']);
            $table->index(['period', 'bucket']);
            $table->index('type');
            $table->index(['period', 'type', 'aggregate', 'bucket']);
        });
    }

    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'UNIT', 'guard_name' => 'web']);
});

it('redirects unauthenticated guest to login when accessing pulse dashboard', function () {
    $response = $this->get('/pulse');

    $response->assertRedirect(route('login'));
});

it('denies access to pulse dashboard for non-super-admin roles with 403 forbidden', function () {
    $roles = ['KEPALA_UNIT', 'KEUANGAN', 'PIC', 'UNIT'];

    foreach ($roles as $roleName) {
        $user = User::create([
            'name' => "User {$roleName}",
            'email' => strtolower($roleName) . '@test.com',
            'password' => bcrypt('secret'),
        ]);
        $user->assignRole($roleName);

        $response = $this->actingAs($user)->get('/pulse');

        $response->assertForbidden();
    }
});

it('allows super-admin to access pulse dashboard', function () {
    $superAdmin = User::create([
        'name' => 'Super Administrator',
        'email' => 'superadmin@pulse-test.com',
        'password' => bcrypt('secret'),
    ]);
    $superAdmin->assignRole('SUPER_ADMIN');

    $response = $this->actingAs($superAdmin)->get('/pulse');

    $response->assertSuccessful();
});
