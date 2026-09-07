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

    // Health check results history table for testing
    if (!Schema::hasTable('health_check_result_history_items')) {
        Schema::create('health_check_result_history_items', function (Blueprint $table) {
            $table->id();
            $table->string('check_name');
            $table->string('check_label');
            $table->string('status');
            $table->text('notification_message')->nullable();
            $table->string('short_summary')->nullable();
            $table->json('meta');
            $table->timestamp('ended_at');
            $table->uuid('batch');
            $table->timestamps();
        });
    }

    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
});

it('redirects unauthenticated guest to login when accessing health endpoints', function () {
    $this->get('/health')->assertRedirect(route('login'));
    $this->get('/health.json')->assertRedirect(route('login'));
});

it('denies access to health dashboard and json for non-super-admin roles with 403', function () {
    $pic = User::create([
        'name' => 'PIC Staff',
        'email' => 'pic@health-test.com',
        'password' => bcrypt('secret'),
    ]);
    $pic->assignRole('PIC');

    $this->actingAs($pic)->get('/health')->assertForbidden();
    $this->actingAs($pic)->get('/health.json')->assertForbidden();
});

it('allows super-admin to access health dashboard and json', function () {
    $superAdmin = User::create([
        'name' => 'Super Admin Health',
        'email' => 'superadmin@health-test.com',
        'password' => bcrypt('secret'),
    ]);
    $superAdmin->assignRole('SUPER_ADMIN');

    $responseHtml = $this->actingAs($superAdmin)->get('/health');
    $responseHtml->assertSuccessful();

    $responseJson = $this->actingAs($superAdmin)->get('/health.json');
    $responseJson->assertSuccessful();
    $responseJson->assertJsonStructure([
        'checkResults',
    ]);
});

it('runs health checks command without unhandled exceptions', function () {
    $this->artisan(\Spatie\Health\Commands\RunHealthChecksCommand::class)
        ->assertSuccessful();
});
