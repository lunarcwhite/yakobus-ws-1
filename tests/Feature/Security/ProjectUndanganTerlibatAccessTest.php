<?php

use App\Filament\Actions\ApproveProgramKerjaAction;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\Aktor;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\Peran;
use App\Models\ProgramKerja;
use App\Models\User;
use App\Enums\StatusApproval;
use App\Slug\PicProject;
use App\Utils\Database\QueryUtils;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Model::unguard();

    // Setup SQLite In-Memory schema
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

    if (!Schema::hasTable('permissions')) {
        Schema::create('permissions', function (Blueprint $table) {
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

    if (!Schema::hasTable('model_has_permissions')) {
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('role_has_permissions')) {
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('status')->nullable();
            $table->string('status_approval')->default('Diajukan');
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('peran')) {
        Schema::create('peran', function (Blueprint $table) {
            $table->id();
            $table->string('peran')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('darci')) {
        Schema::create('darci', function (Blueprint $table) {
            $table->id();
            $table->string('darci')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor')) {
        Schema::create('aktor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_darci')->nullable();
            $table->unsignedBigInteger('id_peran')->nullable();
            $table->string('unit_bagian_terkait')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pj_activities')) {
        Schema::create('pj_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pj_activity_approvals')) {
        Schema::create('pj_activity_approvals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('activity_id');
            $table->unsignedBigInteger('unit_id');
            $table->string('status')->default('approved');
            $table->timestamps();
        });
    }

    // Seed roles and permissions
    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);

    Permission::firstOrCreate(['name' => 'View:ProgramKerja', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'Update:ProgramKerja', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'Delete:ProgramKerja', 'guard_name' => 'web']);
});

test('user from invited unit (ProjectUndangan) can resolve ProgramKerjaResource route binding', function () {
    $orgSMA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));
    $orgSMP = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));

    $userSMP = User::create(['name' => 'Kepala SMP', 'email' => 'ku_smp@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userSMP->assignRole('KEPALA_UNIT');
    $userSMP->organizations()->attach($orgSMP->id);

    // Project milik SMA
    $prokerSMA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'nama_program_kerja' => 'Bazar SMA',
        'id_organization' => $orgSMA->id,
    ]));

    // Aktivitas kolaborasi mengundang SMP dan sudah diapprove
    $activity = PenjadwalanAktivitas::withoutEvents(fn() => PenjadwalanAktivitas::create([
        'id_program_kerja' => $prokerSMA->id,
        'nama' => 'Pameran Bersama',
        'created_by' => $orgSMA->id,
    ]));

    PenjadwalanAktivitasApproval::withoutEvents(fn() => PenjadwalanAktivitasApproval::create([
        'activity_id' => $activity->id,
        'unit_id' => $orgSMP->id,
        'status' => 'approved',
    ]));

    Auth::login($userSMP);

    // Route binding query pada ProgramKerjaResource
    $query = ProgramKerjaResource::getRecordRouteBindingEloquentQuery();

    expect($query->where('id', $prokerSMA->id)->exists())->toBeTrue();
});

test('user from involved unit in RACI (ProjectTerlibat) can resolve ProgramKerjaResource route binding', function () {
    $orgSMA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));
    $orgSMP = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));

    $userSMP = User::create(['name' => 'Unit SMP Staff', 'email' => 'staff_smp@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userSMP->assignRole('UNIT');
    $userSMP->organizations()->attach($orgSMP->id);

    // Project milik SMA
    $prokerSMA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'nama_program_kerja' => 'Olimpiade Sains SMA',
        'id_organization' => $orgSMA->id,
    ]));

    // Aktor mencatat unit_bagian_terkait = SMP
    Aktor::withoutEvents(fn() => Aktor::create([
        'id_program_kerja' => $prokerSMA->id,
        'unit_bagian_terkait' => 'SMP',
    ]));

    Auth::login($userSMP);

    $query = ProgramKerjaResource::getRecordRouteBindingEloquentQuery();

    expect($query->where('id', $prokerSMA->id)->exists())->toBeTrue();
});

test('employee / PIC assigned in RACI (ProjectTerlibat) can resolve ProgramKerjaResource route binding', function () {
    $orgSMA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));
    $orgSMP = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));

    $userPIC = User::create(['name' => 'John PIC', 'email' => 'john_pic@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userPIC->assignRole('PIC');
    $userPIC->organizations()->attach($orgSMP->id);

    $employee = Employee::withoutEvents(fn() => Employee::create([
        'nama' => 'John Doe',
        'user_id' => $userPIC->id,
        'email' => 'john_pic@yakobus.sch.id',
    ]));

    $peranPanitia = Peran::withoutEvents(fn() => Peran::create(['peran' => 'Panitia Lapangan']));

    // Project milik SMA
    $prokerSMA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'nama_program_kerja' => 'Pentas Seni SMA',
        'id_organization' => $orgSMA->id,
    ]));

    // John terlibat sebagai panitia di project SMA
    Aktor::withoutEvents(fn() => Aktor::create([
        'id_program_kerja' => $prokerSMA->id,
        'id_employee' => $employee->id,
        'id_peran' => $peranPanitia->id,
    ]));

    Auth::login($userPIC);

    $query = ProgramKerjaResource::getRecordRouteBindingEloquentQuery();

    expect($query->where('id', $prokerSMA->id)->exists())->toBeTrue();
});

test('unrelated unit user is strictly blocked by Anti-IDOR (404 Not Found)', function () {
    $orgSMA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));
    $orgTK = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'TK']));

    $userTK = User::create(['name' => 'Kepala TK', 'email' => 'ku_tk@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userTK->assignRole('KEPALA_UNIT');
    $userTK->organizations()->attach($orgTK->id);

    // Project milik SMA (TK tidak diundang dan tidak terlibat)
    $prokerSMA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'nama_program_kerja' => 'Studi Banding SMA',
        'id_organization' => $orgSMA->id,
    ]));

    Auth::login($userTK);

    $query = ProgramKerjaResource::getRecordRouteBindingEloquentQuery();

    // Pastikan 404 / record tidak ada dalam query
    expect($query->where('id', $prokerSMA->id)->exists())->toBeFalse();
});

test('user from invited or involved unit cannot update or delete project of other unit', function () {
    $orgSMA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));
    $orgSMP = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));

    $userSMP = User::create(['name' => 'Kepala SMP', 'email' => 'ku_smp_2@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userSMP->assignRole('KEPALA_UNIT');
    $userSMP->givePermissionTo(['Update:ProgramKerja', 'Delete:ProgramKerja']);
    $userSMP->organizations()->attach($orgSMP->id);

    $prokerSMA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'nama_program_kerja' => 'Event SMA',
        'id_organization' => $orgSMA->id,
    ]));

    // Aktor mencatat SMP terlibat
    Aktor::withoutEvents(fn() => Aktor::create([
        'id_program_kerja' => $prokerSMA->id,
        'unit_bagian_terkait' => 'SMP',
    ]));

    Auth::login($userSMP);

    // Kebijakan update dan delete harus menolak
    $policy = new \App\Policies\ProgramKerjaPolicy();
    expect($policy->update($userSMP, $prokerSMA))->toBeFalse();
    expect($policy->delete($userSMP, $prokerSMA))->toBeFalse();
});

test('Kepala Unit from invited or involved unit cannot approve another unit project', function () {
    $orgSMA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));
    $orgSMP = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));

    $kuSMP = User::create(['name' => 'Kepala SMP', 'email' => 'ku_smp_3@yakobus.sch.id', 'password' => bcrypt('password')]);
    $kuSMP->assignRole('KEPALA_UNIT');
    $kuSMP->organizations()->attach($orgSMP->id);

    $prokerSMA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'nama_program_kerja' => 'Project SMA Diajukan',
        'id_organization' => $orgSMA->id,
        'status_approval' => StatusApproval::DIAJUKAN->value,
    ]));

    // Aktor mencatat SMP terlibat
    Aktor::withoutEvents(fn() => Aktor::create([
        'id_program_kerja' => $prokerSMA->id,
        'unit_bagian_terkait' => 'SMP',
    ]));

    Auth::login($kuSMP);

    // Action approveProgramKU harus NOT visible bagi Kepala Unit SMP pada project SMA
    $action = ApproveProgramKerjaAction::make($kuSMP);
    $action->record($prokerSMA);

    expect($action->isVisible())->toBeFalse();
});
