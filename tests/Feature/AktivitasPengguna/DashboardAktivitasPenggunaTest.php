<?php

use App\Filament\Pages\AktivitasPengguna\DashboardAktivitasPengguna;
use App\Filament\Widgets\AktivitasPengguna\AktivitasTerbaruTableWidget;
use App\Filament\Widgets\AktivitasPengguna\DistribusiRoleChartWidget;
use App\Filament\Widgets\AktivitasPengguna\OnlineUsersTableWidget;
use App\Filament\Widgets\AktivitasPengguna\RiwayatLoginTableWidget;
use App\Filament\Widgets\AktivitasPengguna\StatsOverviewAktivitasPengguna;
use App\Models\Organization;
use App\Models\Session;
use App\Models\User;
use Carbon\Carbon;
use Filament\Tables\Table;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    \Illuminate\Database\Eloquent\Model::unguard();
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

    if (!Schema::hasTable('sessions')) {
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload')->nullable();
            $table->integer('last_activity')->index();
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
});

test('OnlineUsersTableWidget queries users with organizations and roles without RelationNotFoundException', function () {
    $orgTK = Organization::withoutEvents(fn () => Organization::create(['nama_organization' => 'Unit TK']));
    $orgSD = Organization::withoutEvents(fn () => Organization::create(['nama_organization' => 'Unit SD']));

    $userTK = User::create([
        'name' => 'Guru TK',
        'email' => 'guru.tk@test.com',
        'password' => bcrypt('password'),
    ]);
    $userTK->organizations()->attach($orgTK->id);

    $userSD = User::create([
        'name' => 'Guru SD',
        'email' => 'guru.sd@test.com',
        'password' => bcrypt('password'),
    ]);
    $userSD->organizations()->attach($orgSD->id);

    $now = now()->timestamp;
    Session::create([
        'id' => 'sess-tk-1',
        'user_id' => $userTK->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Mozilla/5.0',
        'last_activity' => $now,
    ]);
    Session::create([
        'id' => 'sess-sd-1',
        'user_id' => $userSD->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Mozilla/5.0',
        'last_activity' => $now,
    ]);

    // Test widget instantiation and query execution with no filter
    $widget = new OnlineUsersTableWidget();
    $table = $widget->getTable();
    $results = $table->getQuery()->get();

    expect($results->pluck('id')->all())->toContain($userTK->id, $userSD->id);
    expect($results->first()->relationLoaded('organizations'))->toBeTrue();

    // Test widget with organization filter
    $filteredWidget = new OnlineUsersTableWidget();
    $filteredWidget->pageFilters = ['organization_id' => $orgTK->id];
    $filteredResults = $filteredWidget->getTable()->getQuery()->get();

    expect($filteredResults->pluck('id')->all())->toContain($userTK->id);
    expect($filteredResults->pluck('id')->all())->not->toContain($userSD->id);
});

test('RiwayatLoginTableWidget queries sessions with user organizations without RelationNotFoundException', function () {
    $orgTK = Organization::withoutEvents(fn () => Organization::create(['nama_organization' => 'Unit TK']));
    $userTK = User::create([
        'name' => 'Guru TK',
        'email' => 'guru.tk2@test.com',
        'password' => bcrypt('password'),
    ]);
    $userTK->organizations()->attach($orgTK->id);

    Session::create([
        'id' => 'sess-hist-1',
        'user_id' => $userTK->id,
        'ip_address' => '192.168.1.1',
        'user_agent' => 'Mozilla/5.0',
        'last_activity' => now()->timestamp,
    ]);

    $widget = new RiwayatLoginTableWidget();
    $results = $widget->getTable()->getQuery()->get();

    expect($results->count())->toBeGreaterThanOrEqual(1);
    $session = $results->firstWhere('id', 'sess-hist-1');
    expect($session)->not->toBeNull();
    expect($session->user->organizations->first()->nama_organization)->toBe('Unit TK');
});

test('AktivitasTerbaruTableWidget queries activity log with polymorphic user organizations without RelationNotFoundException', function () {
    $orgSMA = Organization::withoutEvents(fn () => Organization::create(['nama_organization' => 'Unit SMA']));
    $userSMA = User::create([
        'name' => 'Guru SMA',
        'email' => 'guru.sma@test.com',
        'password' => bcrypt('password'),
    ]);
    $userSMA->organizations()->attach($orgSMA->id);

    Activity::create([
        'log_name' => 'auth',
        'description' => 'User logged in',
        'causer_type' => User::class,
        'causer_id' => $userSMA->id,
        'created_at' => now(),
    ]);

    $widget = new AktivitasTerbaruTableWidget();
    $results = $widget->getTable()->getQuery()->get();

    expect($results->count())->toBeGreaterThanOrEqual(1);
    $activity = $results->first();
    expect($activity->causer)->toBeInstanceOf(User::class);
    expect($activity->causer->organizations->first()->nama_organization)->toBe('Unit SMA');
});

test('StatsOverviewAktivitasPengguna computes correct stats without errors', function () {
    $org = Organization::withoutEvents(fn () => Organization::create(['nama_organization' => 'Unit SMP']));
    $user = User::create([
        'name' => 'Kepala SMP',
        'email' => 'ku.smp@test.com',
        'password' => bcrypt('password'),
    ]);
    $user->organizations()->attach($org->id);

    \Illuminate\Support\Facades\Auth::login($user);

    $widget = new StatsOverviewAktivitasPengguna();
    $reflection = new \ReflectionClass($widget);
    $method = $reflection->getMethod('getStats');
    $method->setAccessible(true);
    $stats = $method->invoke($widget);

    expect($stats)->toBeArray();
    expect(count($stats))->toBe(1);

    \Illuminate\Support\Facades\Auth::logout();
});

test('DistribusiRoleChartWidget computes role distribution without errors', function () {
    $org = Organization::withoutEvents(fn () => Organization::create(['nama_organization' => 'Unit SMA']));
    $role = Role::create(['name' => 'GURU', 'guard_name' => 'web']);
    $user = User::create([
        'name' => 'Guru Kimia',
        'email' => 'guru.kimia@test.com',
        'password' => bcrypt('password'),
    ]);
    $user->organizations()->attach($org->id);
    $user->assignRole($role);

    \Illuminate\Support\Facades\Auth::login($user);

    $widget = new DistribusiRoleChartWidget();
    $reflection = new \ReflectionClass($widget);
    $method = $reflection->getMethod('getOptions');
    $method->setAccessible(true);
    $options = $method->invoke($widget);

    expect($options)->toBeArray();
    expect($options['series'])->toBeArray();

    \Illuminate\Support\Facades\Auth::logout();
});

test('DashboardAktivitasPengguna preselects unit name and disables filter for KEPALA_UNIT and UNIT accounts', function () {
    \Illuminate\Support\Facades\Gate::before(fn () => true);

    if (!Schema::hasTable('permissions')) {
        Schema::create('permissions', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('model_has_permissions')) {
        Schema::create('model_has_permissions', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('role_has_permissions')) {
        Schema::create('role_has_permissions', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
        });
    }

    if (!Schema::hasColumn('organization', 'is_tampilkan')) {
        Schema::table('organization', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->boolean('is_tampilkan')->default(true);
        });
    }

    $orgTK = Organization::withoutEvents(fn () => Organization::create(['nama_organization' => 'Unit TK', 'is_tampilkan' => true]));
    $orgSD = Organization::withoutEvents(fn () => Organization::create(['nama_organization' => 'Unit SD', 'is_tampilkan' => true]));

    Role::findOrCreate('KEPALA_UNIT', 'web');
    Role::findOrCreate('UNIT', 'web');
    Role::findOrCreate('SUPER_ADMIN', 'web');

    $kepalaUnit = User::create([
        'name' => 'Kepala TK',
        'email' => 'kepala.tk@test.com',
        'password' => bcrypt('password'),
    ]);
    $kepalaUnit->assignRole('KEPALA_UNIT');
    $kepalaUnit->organizations()->attach($orgTK->id);

    \Illuminate\Support\Facades\Auth::login($kepalaUnit);

    $page = new DashboardAktivitasPengguna();
    session()->put($page->getFiltersSessionKey(), ['organization_id' => '']);

    $component = \Livewire\Livewire::test(DashboardAktivitasPengguna::class)
        ->assertSet('filters.organization_id', (string) $orgTK->id);

    $select = collect($component->instance()->getFiltersForm()->getFlatComponents(withHidden: true))
        ->first(fn ($c) => $c instanceof \Filament\Forms\Components\Select && $c->getName() === 'organization_id');

    expect($select->getOptions())->toBe([$orgTK->id => 'Unit TK'])
        ->and($select->isDisabled())->toBeTrue();

    $unitUser = User::create([
        'name' => 'Akun Unit SD',
        'email' => 'unit.sd@test.com',
        'password' => bcrypt('password'),
    ]);
    $unitUser->assignRole('UNIT');
    $unitUser->organizations()->attach($orgSD->id);

    \Illuminate\Support\Facades\Auth::login($unitUser);

    $unitComponent = \Livewire\Livewire::test(DashboardAktivitasPengguna::class)
        ->assertSet('filters.organization_id', (string) $orgSD->id);

    $unitSelect = collect($unitComponent->instance()->getFiltersForm()->getFlatComponents(withHidden: true))
        ->first(fn ($c) => $c instanceof \Filament\Forms\Components\Select && $c->getName() === 'organization_id');

    expect($unitSelect->getOptions())->toBe([$orgSD->id => 'Unit SD'])
        ->and($unitSelect->isDisabled())->toBeTrue();

    $adminUser = User::create([
        'name' => 'Admin',
        'email' => 'admin.aktivitas@test.com',
        'password' => bcrypt('password'),
    ]);
    $adminUser->assignRole('SUPER_ADMIN');
    \Illuminate\Support\Facades\Auth::login($adminUser);
    session()->forget($page->getFiltersSessionKey());

    $adminComponent = \Livewire\Livewire::test(DashboardAktivitasPengguna::class)
        ->assertSet('filters.organization_id', '');

    $adminSelect = collect($adminComponent->instance()->getFiltersForm()->getFlatComponents(withHidden: true))
        ->first(fn ($c) => $c instanceof \Filament\Forms\Components\Select && $c->getName() === 'organization_id');

    expect($adminSelect->getOptions())->toHaveKey('')
        ->and($adminSelect->isDisabled())->toBeFalse();

    \Illuminate\Support\Facades\Auth::logout();
});

