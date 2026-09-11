<?php

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Http\Controllers\Cetak\CetakPurchasingController;
use App\Models\AnggaranProgramKerja;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\ProgramKerjaInvestasi;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Database\QueryUtils;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    Model::unguard();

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
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja_investasis')) {
        Schema::create('program_kerja_investasis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kegiatan')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->integer('is_active')->default(1);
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
});

it('verifies purchasing@mail.com account setup, role, and permissions', function () {
    $role = Role::firstOrCreate(['name' => 'PURCHASING', 'guard_name' => 'web']);
    $permissions = ['View:PurchasingProject', 'View:ProgramKerja', 'View:AnggaranProgramKerja'];
    foreach ($permissions as $p) {
        $perm = Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
    }

    $uPurchasing = User::create([
        'name' => 'LISA WIBOWO',
        'email' => 'purchasing@mail.com',
        'password' => bcrypt('password'),
    ]);
    $uPurchasing->assignRole('PURCHASING');

    expect($uPurchasing->hasRole('PURCHASING'))->toBeTrue();
    expect($uPurchasing->can('View:PurchasingProject'))->toBeTrue();
    expect($uPurchasing->can('View:ProgramKerja'))->toBeTrue();
    expect($uPurchasing->can('View:AnggaranProgramKerja'))->toBeTrue();
});

it('restricts purchasing role table query to GA1, GA2, and investment projects only (excluding non-investasi Yayasan and other units)', function () {
    $rolePurchasing = Role::firstOrCreate(['name' => 'PURCHASING', 'guard_name' => 'web']);

    $orgGA1 = Organization::create(['nama_organization' => 'GA1']);
    $orgGA2 = Organization::create(['nama_organization' => 'GA2']);
    $orgYayasan = Organization::create(['nama_organization' => 'YAYASAN']);
    $orgSD = Organization::create(['nama_organization' => 'SD']);
    $orgSMP = Organization::create(['nama_organization' => 'SMP']);

    $uPurchasing = User::create([
        'name' => 'LISA WIBOWO',
        'email' => 'purchasing@mail.com',
        'password' => bcrypt('password'),
    ]);
    $uPurchasing->assignRole($rolePurchasing);
    $uPurchasing->organizations()->attach($orgYayasan->id);

    // 1. Projects GA1 (both investment & non-investment should be VISIBLE)
    $prokerGA1NonInvest = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'GA1 Non Invest', 'id_organization' => $orgGA1->id]));
    $prokerGA1Invest = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'GA1 Invest', 'id_organization' => $orgGA1->id]));
    ProgramKerjaInvestasi::withoutEvents(fn() => ProgramKerjaInvestasi::create(['id_program_kerja' => $prokerGA1Invest->id]));

    // 2. Projects GA2 (both investment & non-investment should be VISIBLE)
    $prokerGA2NonInvest = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'GA2 Non Invest', 'id_organization' => $orgGA2->id]));
    $prokerGA2Invest = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'GA2 Invest', 'id_organization' => $orgGA2->id]));
    ProgramKerjaInvestasi::withoutEvents(fn() => ProgramKerjaInvestasi::create(['id_program_kerja' => $prokerGA2Invest->id]));

    // 3. Projects SD (Investasi VISIBLE, Non-Investasi HIDDEN)
    $prokerSDNonInvest = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'SD Non Invest', 'id_organization' => $orgSD->id]));
    $prokerSDInvest = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'SD Invest', 'id_organization' => $orgSD->id]));
    ProgramKerjaInvestasi::withoutEvents(fn() => ProgramKerjaInvestasi::create(['id_program_kerja' => $prokerSDInvest->id]));

    // 4. Projects SMP (Investasi VISIBLE, Non-Investasi HIDDEN)
    $prokerSMPNonInvest = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'SMP Non Invest', 'id_organization' => $orgSMP->id]));
    $prokerSMPInvest = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'SMP Invest', 'id_organization' => $orgSMP->id]));
    ProgramKerjaInvestasi::withoutEvents(fn() => ProgramKerjaInvestasi::create(['id_program_kerja' => $prokerSMPInvest->id]));

    // 5. Projects YAYASAN (Investasi VISIBLE, Non-Investasi HIDDEN - critical requirement!)
    $prokerYayasanNonInvest = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Yayasan Non Invest', 'id_organization' => $orgYayasan->id]));
    $prokerYayasanInvest = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Yayasan Invest', 'id_organization' => $orgYayasan->id]));
    ProgramKerjaInvestasi::withoutEvents(fn() => ProgramKerjaInvestasi::create(['id_program_kerja' => $prokerYayasanInvest->id]));

    Auth::login($uPurchasing);

    $query = QueryUtils::applyAccessControl(ProgramKerja::query());
    $visibleIds = $query->pluck('id')->all();

    // Assert GA1 & GA2 visible (all projects)
    expect($visibleIds)->toContain($prokerGA1NonInvest->id)
        ->toContain($prokerGA1Invest->id)
        ->toContain($prokerGA2NonInvest->id)
        ->toContain($prokerGA2Invest->id);

    // Assert Investment projects from other units visible
    expect($visibleIds)->toContain($prokerSDInvest->id)
        ->toContain($prokerSMPInvest->id)
        ->toContain($prokerYayasanInvest->id);

    // Assert Non-Investment projects from other units HIDDEN
    expect($visibleIds)->not->toContain($prokerSDNonInvest->id)
        ->not->toContain($prokerSMPNonInvest->id)
        ->not->toContain($prokerYayasanNonInvest->id);
});

it('scopes child models via relationToProgram for purchasing role', function () {
    $rolePurchasing = Role::firstOrCreate(['name' => 'PURCHASING', 'guard_name' => 'web']);
    $orgGA1 = Organization::create(['nama_organization' => 'GA1']);
    $orgSD = Organization::create(['nama_organization' => 'SD']);
    $orgYayasan = Organization::create(['nama_organization' => 'YAYASAN']);

    $uPurchasing = User::create([
        'name' => 'LISA WIBOWO',
        'email' => 'purchasing@mail.com',
        'password' => bcrypt('password'),
    ]);
    $uPurchasing->assignRole($rolePurchasing);

    $prokerGA1 = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'GA1 Proker', 'id_organization' => $orgGA1->id]));
    $eventGA1 = TanggalPelaksanaanKegiatan::withoutEvents(fn() => TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'GA1 Event', 'id_program_kerja' => $prokerGA1->id]));

    $prokerSDInvest = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'SD Invest Proker', 'id_organization' => $orgSD->id]));
    ProgramKerjaInvestasi::withoutEvents(fn() => ProgramKerjaInvestasi::create(['id_program_kerja' => $prokerSDInvest->id]));
    $eventSDInvest = TanggalPelaksanaanKegiatan::withoutEvents(fn() => TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'SD Invest Event', 'id_program_kerja' => $prokerSDInvest->id]));

    $prokerSDNonInvest = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'SD Non Invest Proker', 'id_organization' => $orgSD->id]));
    $eventSDNonInvest = TanggalPelaksanaanKegiatan::withoutEvents(fn() => TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'SD Non Invest Event', 'id_program_kerja' => $prokerSDNonInvest->id]));

    $prokerYayasanNonInvest = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Yayasan Non Invest Proker', 'id_organization' => $orgYayasan->id]));
    $eventYayasanNonInvest = TanggalPelaksanaanKegiatan::withoutEvents(fn() => TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Yayasan Non Invest Event', 'id_program_kerja' => $prokerYayasanNonInvest->id]));

    Auth::login($uPurchasing);

    $eventQuery = QueryUtils::applyAccessControl(TanggalPelaksanaanKegiatan::query(), 'programKerja');
    $visibleEventIds = $eventQuery->pluck('id')->all();

    expect($visibleEventIds)->toContain($eventGA1->id)
        ->toContain($eventSDInvest->id)
        ->not->toContain($eventSDNonInvest->id)
        ->not->toContain($eventYayasanNonInvest->id);
});

it('enforces route binding anti-IDOR in ProgramKerjaResource for purchasing role', function () {
    $rolePurchasing = Role::firstOrCreate(['name' => 'PURCHASING', 'guard_name' => 'web']);
    $orgGA1 = Organization::create(['nama_organization' => 'GA1']);
    $orgSD = Organization::create(['nama_organization' => 'SD']);
    $orgYayasan = Organization::create(['nama_organization' => 'YAYASAN']);

    $uPurchasing = User::create([
        'name' => 'LISA WIBOWO',
        'email' => 'purchasing@mail.com',
        'password' => bcrypt('password'),
    ]);
    $uPurchasing->assignRole($rolePurchasing);
    $uPurchasing->organizations()->attach($orgYayasan->id);

    $prokerGA1 = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'GA1 Proker', 'id_organization' => $orgGA1->id]));

    $prokerSDInvest = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'SD Invest Proker', 'id_organization' => $orgSD->id]));
    ProgramKerjaInvestasi::withoutEvents(fn() => ProgramKerjaInvestasi::create(['id_program_kerja' => $prokerSDInvest->id]));

    $prokerSDNonInvest = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'SD Non Invest Proker', 'id_organization' => $orgSD->id]));

    $prokerYayasanNonInvest = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Yayasan Non Invest Proker', 'id_organization' => $orgYayasan->id]));

    Auth::login($uPurchasing);

    $bindingQuery = ProgramKerjaResource::getRecordRouteBindingEloquentQuery();

    // GA1 and Investment projects can be resolved
    expect((clone $bindingQuery)->where('id', $prokerGA1->id)->exists())->toBeTrue();
    expect((clone $bindingQuery)->where('id', $prokerSDInvest->id)->exists())->toBeTrue();

    // Other units and Yayasan non-investment projects CANNOT be resolved (Anti-IDOR protection)
    expect((clone $bindingQuery)->where('id', $prokerSDNonInvest->id)->exists())->toBeFalse();
    expect((clone $bindingQuery)->where('id', $prokerYayasanNonInvest->id)->exists())->toBeFalse();
});

it('authorizes CetakPurchasingController only for purchasing and executive roles', function () {
    Role::firstOrCreate(['name' => 'PURCHASING', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'UNIT', 'guard_name' => 'web']);

    $uPurchasing = User::create([
        'name' => 'LISA WIBOWO',
        'email' => 'purchasing@mail.com',
        'password' => bcrypt('password'),
    ]);
    $uPurchasing->assignRole('PURCHASING');

    $uUnit = User::create([
        'name' => 'Guru Biasa',
        'email' => 'guru@mail.com',
        'password' => bcrypt('password'),
    ]);
    $uUnit->assignRole('UNIT');

    $controller = new CetakPurchasingController();

    // 1. Non-purchasing role is aborted with 403
    Auth::login($uUnit);
    try {
        $controller->cetakSemua(new Request());
        $this->fail('Expected HttpException 403 was not thrown');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(403);
    }

    try {
        $controller->cetakSatu(999);
        $this->fail('Expected HttpException 403 was not thrown');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(403);
    }
});
