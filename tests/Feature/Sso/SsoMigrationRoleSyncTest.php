<?php

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Model::unguard();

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
            $table->string('nama_organization');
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

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->nullable();
            $table->string('nama');
            $table->string('email')->nullable();
            $table->string('job_position')->nullable();
            $table->string('job_level')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kepala_unit')) {
        Schema::create('kepala_unit', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization');
            $table->unsignedBigInteger('id_employee');
            $table->timestamps();
        });
    }
});

it('correctly syncs roles, names, and organizations in sso import migration', function () {
    // 1. Setup user data
    $uPlh = User::create(['name' => 'Executive Director', 'email' => 'executive_director@mail.com', 'password' => 'secret']);
    $uMgt = User::create(['name' => 'Manajemen Yayasan', 'email' => 'manajemen_yayasan@mail.com', 'password' => 'secret']);
    $uFb = User::create(['name' => 'Foundation Board', 'email' => 'foundation_board@mail.com', 'password' => 'secret']);
    $uFo = User::create(['name' => 'Finance & Operation', 'email' => 'finance_operation@mail.com', 'password' => 'secret']);

    $orgYayasan = Organization::create(['nama_organization' => 'YAYASAN']);
    $orgSMP = Organization::create(['nama_organization' => 'SMP']);

    // Setup Kepala Unit employee
    $uKu = User::create(['name' => 'Petrus Sutrisno', 'email' => 'petrus_sutrisno@mail.com', 'password' => 'secret']);
    $empKu = DB::table('employee')->insertGetId([
        'nama' => 'Petrus Sutrisno',
        'email' => 'petrus_sutrisno@mail.com',
        'user_id' => $uKu->id,
    ]);
    DB::table('kepala_unit')->insert([
        'id_organization' => $orgSMP->id,
        'id_employee' => $empKu,
    ]);

    // Setup Wakasek employee
    $uWakasek = User::create(['name' => 'Adhita Perkasa', 'email' => 'adhita_perkasa@mail.com', 'password' => 'secret']);
    DB::table('employee')->insert([
        'nama' => 'Adhita Perkasa',
        'email' => 'adhita_perkasa@mail.com',
        'job_level' => 'WAKASEK',
        'user_id' => $uWakasek->id,
    ]);

    // 2. Jalankan migration up()
    $migration = require database_path('migrations/2026_08_31_000001_sync_sso_import_roles_and_users.php');
    $migration->up();

    // 3. Assert updates
    expect($uPlh->fresh()->name)->toBe('CHEN JULIANA')
        ->and($uMgt->fresh()->name)->toBe('CHEN JULIANA')
        ->and($uFb->fresh()->name)->toBe('CHEN JULIANA')
        ->and($uFo->fresh()->name)->toBe('THERESIA EMIYATI');

    // Assert User 22 attached to YAYASAN organization
    $hasYayasan = DB::table('user_organization')
        ->where('id_user', $uPlh->id)
        ->where('id_organization', $orgYayasan->id)
        ->exists();
    expect($hasYayasan)->toBeTrue();

    // Assert Kepala Unit role assigned
    expect($uKu->fresh()->hasRole('KEPALA_UNIT'))->toBeTrue();

    // Assert Wakasek role assigned
    expect($uWakasek->fresh()->hasRole('UNIT'))->toBeTrue();
});

it('consolidates chen juliana roles PLH, YAYASAN, MANAJEMEN into executive_director account without deleting accounts', function () {
    $uPlh = User::create(['name' => 'CHEN JULIANA', 'email' => 'executive_director@mail.com', 'password' => 'secret']);
    $uMgt = User::create(['name' => 'CHEN JULIANA', 'email' => 'manajemen_yayasan@mail.com', 'password' => 'secret']);
    $uFb = User::create(['name' => 'CHEN JULIANA', 'email' => 'foundation_board@mail.com', 'password' => 'secret']);

    $orgYayasan = Organization::create(['nama_organization' => 'YAYASAN']);

    // Setup employee Chen Juliana
    $empCj = \App\Models\Employee::create([
        'nama' => 'CHEN JULIANA',
        'email' => 'juliana.chen@yakobus.sch.id',
        'job_position' => 'KEUANGAN',
        'job_level' => 'PLH',
        'user_id' => null,
    ]);

    // Setup employee Theresia Emiyati
    $uFinance = User::create(['name' => 'THERESIA EMIYATI', 'email' => 'finance_operation@mail.com', 'password' => 'secret']);
    $empFinance = \App\Models\Employee::create([
        'nama' => 'THERESIA EMIYATI',
        'email' => 'theresia7879@gmail.com',
        'job_position' => 'KEUANGAN',
        'job_level' => 'SUPERVISOR',
        'user_id' => null,
    ]);

    // Setup employee Lisa Wibowo & user Purchasing
    $uPurchasing = User::create(['name' => 'PURCHASING', 'email' => 'purchasing@mail.com', 'password' => 'secret']);
    $empPurchasing = \App\Models\Employee::create([
        'nama' => 'LISA WIBOWO',
        'email' => 'lisawibowosalatiga@gmail.com',
        'job_position' => 'PEMBELIAN',
        'job_level' => 'SUPERVISOR',
        'user_id' => null,
    ]);

    $migration = require database_path('migrations/2026_08_31_000002_consolidate_chen_juliana_roles.php');
    $migration->up();

    // 1. Akun utama memiliki ketiga role
    $rolesMain = $uPlh->fresh()->getAvailableRoles();
    expect($rolesMain)->toContain('PLH', 'YAYASAN', 'MANAJEMEN');

    // 2. Akun sekunder tetap ada (tidak dihapus) dan juga memiliki akses role
    expect(User::where('email', 'foundation_board@mail.com')->exists())->toBeTrue();
    expect(User::where('email', 'manajemen_yayasan@mail.com')->exists())->toBeTrue();

    expect($uFb->fresh()->getAvailableRoles())->toContain('PLH', 'YAYASAN', 'MANAJEMEN');
    expect($uMgt->fresh()->getAvailableRoles())->toContain('PLH', 'YAYASAN', 'MANAJEMEN');

    // 3. Profil kepegawaian terhubung ke akun utama
    expect($empCj->fresh()->user_id)->toBe($uPlh->id)
        ->and($uPlh->fresh()->employee->id)->toBe($empCj->id)
        ->and($empFinance->fresh()->user_id)->toBe($uFinance->id)
        ->and($uFinance->fresh()->employee->id)->toBe($empFinance->id)
        ->and($empPurchasing->fresh()->user_id)->toBe($uPurchasing->id)
        ->and($uPurchasing->fresh()->employee->id)->toBe($empPurchasing->id)
        ->and($uPurchasing->fresh()->name)->toBe('LISA WIBOWO');

    // Assert User Purchasing attached to YAYASAN organization
    $purchasingHasYayasan = DB::table('user_organization')
        ->where('id_user', $uPurchasing->id)
        ->where('id_organization', $orgYayasan->id)
        ->exists();
    expect($purchasingHasYayasan)->toBeTrue();

    // Assert User Purchasing assigned PURCHASING role
    expect($uPurchasing->fresh()->hasRole('PURCHASING'))->toBeTrue();
});


