<?php

use App\Filament\Pages\Honor\RekapHonorPerUnit;
use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewLpj;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewPelaksanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Livewire\Topbar\TahunPelajaranSwitcher;
use App\Models\AnggaranProgramKerja;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Budget\BudgetStat;
use App\Utils\Database\QueryUtils;
use App\Utils\Evaluasi\EvaluasiKuartalHelper;
use App\Utils\Scorecard\BudgetScorecardDetailHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Model::unguard();

    // 1. Setup SQLite in-memory tables if missing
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
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('email')->nullable();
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

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('status')->nullable();
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kegiatan')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->integer('frekuensi')->default(0);
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('lokasi_kegiatan')->nullable();
            $table->timestamp('pelaksanaan_submitted_at')->nullable();
            $table->timestamp('lpj_submitted_at')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->decimal('nominal', 15, 2)->default(0);
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('update_anggaran_program_kerja')) {
        Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    // 2. Setup Role, Permissions, and User
    $this->role = Role::firstOrCreate(['name' => 'PENGURUS_YAYASAN', 'guard_name' => 'web']);

    // Seed view permissions
    $permissions = [
        'ViewAny:ProgramKerja', 'View:ProgramKerja',
        'ViewAny:AnggaranProgramKerja', 'View:AnggaranProgramKerja',
        'ViewAny:PengajuanPencairanAnggaran', 'View:PengajuanPencairanAnggaran',
        'ViewAny:RealisasiAnggaran', 'View:RealisasiAnggaran',
        'ViewAny:TanggalPelaksanaanKegiatan', 'View:TanggalPelaksanaanKegiatan',
        'ViewAny:TanggalFrekuensiPelaksanaanProject', 'View:TanggalFrekuensiPelaksanaanProject',
        'View:LpjEvent', 'View:ProjectReport',
    ];

    foreach ($permissions as $p) {
        $perm = Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        $this->role->givePermissionTo($perm);
    }

    $this->orgYayasan = Organization::firstOrCreate(
        ['nama_organization' => 'YAYASAN']
    );

    $this->user = User::firstOrCreate(
        ['email' => 'pengurus_yayasan@mail.com'],
        [
            'name' => 'Pengurus Yayasan',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
        ]
    );

    if (! $this->user->hasRole('PENGURUS_YAYASAN')) {
        $this->user->assignRole($this->role);
    }

    $this->user->organizations()->syncWithoutDetaching([$this->orgYayasan->id]);
});

it('verifies pengurus yayasan account setup, role, and organization', function () {
    expect($this->user)->not->toBeNull()
        ->and($this->user->name)->toBe('Pengurus Yayasan')
        ->and($this->user->email)->toBe('pengurus_yayasan@mail.com')
        ->and($this->user->hasRole('PENGURUS_YAYASAN'))->toBeTrue()
        ->and(User::getRoleLabel('PENGURUS_YAYASAN'))->toBe('Pengurus Yayasan');

    $userOrgs = $this->user->organizations->pluck('nama_organization')->all();
    expect($userOrgs)->toContain('YAYASAN');
});

it('verifies strict read-only permissions (can view any, cannot mutate)', function () {
    // View permissions should be true
    expect($this->user->can('ViewAny:ProgramKerja'))->toBeTrue()
        ->and($this->user->can('View:ProgramKerja'))->toBeTrue()
        ->and($this->user->can('ViewAny:AnggaranProgramKerja'))->toBeTrue()
        ->and($this->user->can('View:AnggaranProgramKerja'))->toBeTrue()
        ->and($this->user->can('ViewAny:PengajuanPencairanAnggaran'))->toBeTrue()
        ->and($this->user->can('View:PengajuanPencairanAnggaran'))->toBeTrue()
        ->and($this->user->can('ViewAny:RealisasiAnggaran'))->toBeTrue()
        ->and($this->user->can('View:RealisasiAnggaran'))->toBeTrue();

    // Mutate permissions should be false
    expect($this->user->can('Create:ProgramKerja'))->toBeFalse()
        ->and($this->user->can('Update:ProgramKerja'))->toBeFalse()
        ->and($this->user->can('Delete:ProgramKerja'))->toBeFalse()
        ->and($this->user->can('Create:AnggaranProgramKerja'))->toBeFalse()
        ->and($this->user->can('Update:AnggaranProgramKerja'))->toBeFalse()
        ->and($this->user->can('Delete:AnggaranProgramKerja'))->toBeFalse()
        ->and($this->user->can('Create:PengajuanPencairanAnggaran'))->toBeFalse()
        ->and($this->user->can('Update:PengajuanPencairanAnggaran'))->toBeFalse()
        ->and($this->user->can('Delete:PengajuanPencairanAnggaran'))->toBeFalse()
        ->and($this->user->can('Create:RealisasiAnggaran'))->toBeFalse()
        ->and($this->user->can('Update:RealisasiAnggaran'))->toBeFalse()
        ->and($this->user->can('Delete:RealisasiAnggaran'))->toBeFalse();
});

it('verifies cross-organization visibility and multi-tenant bypass', function () {
    $orgSD = Organization::firstOrCreate(['nama_organization' => 'SD']);
    $orgSMP = Organization::firstOrCreate(['nama_organization' => 'SMP']);

    $prokerSD = ProgramKerja::withoutEvents(fn () => ProgramKerja::create([
        'nama_program_kerja' => 'Proker SD Khusus',
        'id_organization' => $orgSD->id,
    ]));

    $prokerSMP = ProgramKerja::withoutEvents(fn () => ProgramKerja::create([
        'nama_program_kerja' => 'Proker SMP Khusus',
        'id_organization' => $orgSMP->id,
    ]));

    auth()->login($this->user);

    // QueryUtils bypass
    $scopedQuery = QueryUtils::applyAccessControl(ProgramKerja::query());
    $results = $scopedQuery->pluck('id')->all();

    expect($results)->toContain($prokerSD->id)
        ->and($results)->toContain($prokerSMP->id)
        ->and(QueryUtils::getAllowedOrganizationIds($this->user))->toBeNull();

    // Scorecard & Evaluasi bypass
    expect($this->user->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN']))->toBeTrue()
        ->and(EvaluasiKuartalHelper::isGlobalExecutiveUser($this->user))->toBeTrue()
        ->and($this->user->hasActiveRole(['KEPALA_UNIT', 'UNIT', 'PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN']))->toBeTrue();
});

it('verifies managerial navigation registration and academic year switcher access', function () {
    auth()->login($this->user);

    expect(TahunPelajaranSwitcher::canUserAccessSwitcher($this->user))->toBeTrue()
        ->and(ProgramKerjaResource::shouldRegisterNavigation())->toBeTrue()
        ->and(TanggalPelaksanaanKegiatanResource::shouldRegisterNavigation())->toBeTrue()
        ->and(TanggalFrekuensiPelaksanaanProjectResource::shouldRegisterNavigation())->toBeTrue()
        ->and(AnggaranProgramKerjaResource::shouldRegisterNavigation())->toBeTrue()
        ->and(PengajuanPencairanAnggaranResource::shouldRegisterNavigation())->toBeTrue()
        ->and(RekapHonorPerUnit::shouldRegisterNavigation())->toBeTrue();
});

it('verifies submit actions in ViewLpj and ViewPelaksanaan are blocked/hidden for pengurus yayasan', function () {
    auth()->login($this->user);

    // In ViewPelaksanaan
    $viewPelaksanaan = new ViewPelaksanaan();
    $reflectionPelaksanaan = new ReflectionClass($viewPelaksanaan);
    $methodPelaksanaan = $reflectionPelaksanaan->getMethod('getHeaderActions');
    $methodPelaksanaan->setAccessible(true);
    $actionsPelaksanaan = $methodPelaksanaan->invoke($viewPelaksanaan);

    $submitPelaksanaanAction = collect($actionsPelaksanaan)
        ->flatMap(fn ($action) => $action instanceof \Filament\Actions\ActionGroup ? array_values($action->getFlatActions()) : [$action])
        ->first(fn ($action) => $action->getName() === 'submit_pelaksanaan');
    expect($submitPelaksanaanAction)->not->toBeNull()
        ->and($submitPelaksanaanAction->isVisible())->toBeFalse();

    // In ViewLpj
    $viewLpj = new ViewLpj();
    $reflectionLpj = new ReflectionClass($viewLpj);
    $methodLpj = $reflectionLpj->getMethod('getHeaderActions');
    $methodLpj->setAccessible(true);
    $actionsLpj = $methodLpj->invoke($viewLpj);

    $submitLpjAction = collect($actionsLpj)
        ->flatMap(fn ($action) => $action instanceof \Filament\Actions\ActionGroup ? array_values($action->getFlatActions()) : [$action])
        ->first(fn ($action) => $action->getName() === 'submit_lpj');
    expect($submitLpjAction)->not->toBeNull()
        ->and($submitLpjAction->isVisible())->toBeFalse();
});
