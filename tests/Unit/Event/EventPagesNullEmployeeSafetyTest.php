<?php

use App\Filament\Pages\Event\LpjEvent;
use App\Filament\Pages\Event\TabelPelaksanaanEvent;
use App\Filament\Pages\Event\TabelPenggunaanAnggaran;
use App\Filament\Pages\Event\TabelPersiapanEvent;
use App\Filament\Pages\ProgramKerja\ProjectTerlibat;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->date('tanggal_mulai_kegiatan')->nullable();
        $table->date('tanggal_selesai_kegiatan')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('approval_proposal');
    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedTinyInteger('status_approved')->default(0);
        $table->timestamps();
    });

    Schema::dropIfExists('program_kerja');
    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->string('nama_program_kerja')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('employee');
    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama')->nullable();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('organization');
    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->timestamps();
    });

    Schema::dropIfExists('anggaran_program_kerja');
    Schema::create('anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->double('total_budget_line', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('aktor');
    Schema::create('aktor', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('unit_bagian_terkait')->nullable();
        $table->timestamps();
    });

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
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
});

test('TabelPelaksanaanEvent table queries safely without error when user has no linked employee', function () {
    $superAdmin = User::create([
        'name' => 'Super Admin',
        'email' => 'admin_test@test.com',
        'password' => bcrypt('password'),
    ]);
    $role = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $superAdmin->assignRole($role);

    $this->actingAs($superAdmin);

    $page = new TabelPelaksanaanEvent();
    $table = $page->table(Table::make($page));

    expect($table->getQuery()->toSql())->toBeString();
    expect($table->getQuery()->get())->toBeCollection();
});

test('TabelPersiapanEvent table queries safely without error when user has no linked employee', function () {
    $superAdmin = User::create([
        'name' => 'Super Admin',
        'email' => 'admin_test2@test.com',
        'password' => bcrypt('password'),
    ]);
    $role = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $superAdmin->assignRole($role);

    $this->actingAs($superAdmin);

    $page = new TabelPersiapanEvent();
    $table = $page->table(Table::make($page));

    expect($table->getQuery()->toSql())->toBeString();
    expect($table->getQuery()->get())->toBeCollection();
});

test('LpjEvent and TabelPenggunaanAnggaran query safely without error when user has no linked employee', function () {
    $superAdmin = User::create([
        'name' => 'Super Admin',
        'email' => 'admin_test3@test.com',
        'password' => bcrypt('password'),
    ]);
    $role = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $superAdmin->assignRole($role);

    $this->actingAs($superAdmin);

    $lpjPage = new LpjEvent();
    $lpjTable = $lpjPage->table(Table::make($lpjPage));
    expect($lpjTable->getQuery()->get())->toBeCollection();

    $anggaranPage = new TabelPenggunaanAnggaran();
    $anggaranTable = $anggaranPage->table(Table::make($anggaranPage));
    expect($anggaranTable->getQuery()->get())->toBeCollection();
});

test('Event tables filter by employee id correctly when regular user with employee is authenticated', function () {
    $user = User::create([
        'name' => 'Budi User',
        'email' => 'budi@test.com',
        'password' => bcrypt('password'),
    ]);
    $emp = Employee::create([
        'nama' => 'Budi PIC',
        'user_id' => $user->id,
    ]);

    $this->actingAs($user);

    $page = new TabelPelaksanaanEvent();
    $table = $page->table(Table::make($page));

    $sql = $table->getQuery()->toSql();
    expect($sql)->toContain('id_employee');
});
