<?php

use App\Filament\Filters\OrganizationSelectFilter;
use App\Models\Organization;
use App\Models\User;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->default('secret');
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

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });
    }

    Organization::truncate();
    User::truncate();
    Role::truncate();

    Organization::create(['nama_organization' => 'SMP', 'is_active' => true]);
    Organization::create(['nama_organization' => 'TK', 'is_active' => true]);
    Organization::create(['nama_organization' => 'SD', 'is_active' => true]);
    Organization::create(['nama_organization' => 'NonAktif Unit', 'is_active' => false]);
});

test('Organization getFilterOptions returns active organizations ordered by name', function () {
    $options = Organization::getFilterOptions();

    expect($options)->toBeArray()
        ->and(array_values($options))->toBe(['SD', 'SMP', 'TK'])
        ->and(in_array('NonAktif Unit', $options))->toBeFalse();
});

test('OrganizationSelectFilter initializes with default attributes', function () {
    $livewire = Mockery::mock(HasTable::class);
    $livewire->shouldReceive('getTableFilterState')->andReturn(['value' => null]);
    $table = new Table($livewire);

    $filter = OrganizationSelectFilter::make()->table($table);

    expect($filter->getName())->toBe('id_organization');
    expect($filter->getLabel())->toBe('Unit / Organisasi');
    expect($filter->getTargetColumn())->toBe('id_organization');
    expect($filter->getOptions())->toHaveKey(1);
});

test('OrganizationSelectFilter supports custom column and relationship', function () {
    $filter = OrganizationSelectFilter::make('unit_filter')
        ->forRelationship('tanggalPelaksanaanKegiatan.programKerja', 'id_organization');

    expect($filter->getName())->toBe('unit_filter');
    expect($filter->getTargetColumn())->toBe('id_organization');

    $filterCol = OrganizationSelectFilter::make('org_id')
        ->targetColumn('organization_id');

    expect($filterCol->getTargetColumn())->toBe('organization_id');
});

test('OrganizationSelectFilter supports matchByName and pendidikanOnly', function () {
    $filter = OrganizationSelectFilter::make('org_name')
        ->matchByName();

    $options = $filter->getOptions();
    expect($options)->toHaveKey('SD')
        ->and($options['SD'])->toBe('SD');

    $filterPendidikan = OrganizationSelectFilter::make('org_pendidikan')
        ->pendidikanOnly();

    expect($filterPendidikan)->toBeInstanceOf(OrganizationSelectFilter::class);
});

test('OrganizationSelectFilter respects role visibility and alwaysVisible', function () {
    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);

    $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.com']);
    $admin->assignRole('SUPER_ADMIN');

    $ku = User::create(['name' => 'KU', 'email' => 'ku@test.com']);
    $ku->assignRole('KEPALA_UNIT');

    $livewire = Mockery::mock(HasTable::class);
    $table = new Table($livewire);

    $filter = OrganizationSelectFilter::make()->table($table);

    // Act as SUPER_ADMIN
    auth()->setUser($admin);
    expect($filter->isVisible())->toBeTrue();

    // Act as KEPALA_UNIT -> hidden by default for Anti-IDOR
    auth()->setUser($ku);
    expect($filter->isVisible())->toBeFalse();

    // With alwaysVisible -> visible for KEPALA_UNIT too
    $filterAlways = OrganizationSelectFilter::make()->table($table)->alwaysVisible();
    expect($filterAlways->isVisible())->toBeTrue();

    // With visibleToRoles
    $filterRoles = OrganizationSelectFilter::make()->table($table)->visibleToRoles(['KEPALA_UNIT']);
    expect($filterRoles->isVisible())->toBeTrue();
});
