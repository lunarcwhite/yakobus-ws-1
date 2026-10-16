<?php

use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Filament\Resources\Ekstrakurikulers\EkstrakurikulerResource;
use App\Filament\Resources\EkstrakurikulerWs4\EkstrakurikulerWs4Resource;
use App\Filament\Resources\HonorBinaPrestasiAkademiks\HonorBinaPrestasiAkademikResource;
use App\Filament\Resources\HonorBinaPrestasiNonAkademiks\HonorBinaPrestasiNonAkademikResource;
use App\Filament\Resources\HonorEkskurs\HonorEkskurResource;
use App\Filament\Resources\Kelas\KelasResource;
use App\Filament\Resources\KepalaUnits\KepalaUnitResource;
use App\Filament\Resources\MasterFeeBinaPrestasiAkademiks\MasterFeeBinaPrestasiAkademikResource;
use App\Filament\Resources\MasterFeeBinaPrestasiNonAkademiks\MasterFeeBinaPrestasiNonAkademikResource;
use App\Filament\Resources\MppTeacherAssignment\MppTeacherAssignmentResource;
use App\Filament\Resources\PanitiaProgramKerjas\Tables\PanitiaProgramKerjasTable;
use App\Filament\Resources\ProgramKerjaInvestasis\ProgramKerjaInvestasiResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Filament\Resources\ProkerIsBinaPrestasis\ProkerIsBinaPrestasiResource;
use App\Filament\Resources\ProkerIsEkskurs\ProkerIsEkskurResource;
use App\Filament\Resources\ProkerIsPendalamanMateris\ProkerIsPendalamanMateriResource;
use App\Filament\Resources\RekapHonorPerOrangs\RekapHonorPerOrangResource;
use App\Filament\Resources\Siswas\SiswaResource;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\AnggaranProgramKerja;
use App\Models\Ekstrakurikuler;
use App\Models\EkstrakurikulerWs4;
use App\Models\Employee;
use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorEkskur;
use App\Models\Kelas;
use App\Models\KepalaUnit;
use App\Models\MasterFeeBinaPrestasiAkademik;
use App\Models\MasterFeeBinaPrestasiNonAkademik;
use App\Models\MppTeacherAssignment;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\ProgramKerjaInvestasi;
use App\Models\ProkerIsBinaPrestasi;
use App\Models\ProkerIsEkskur;
use App\Models\ProkerIsPendalamanMateri;
use App\Models\RekapHonorPerOrang;
use App\Models\Siswa;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Database\QueryUtils;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    // Setup SQLite In-Memory schema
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

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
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
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('update_anggaran_program_kerja')) {
        Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('honor')) {
        Schema::create('honor', function (Blueprint $table) {
            $table->id();
            $table->integer('bulan')->default(1);
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_honor')) {
        Schema::create('pengajuan_honor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_honor')->nullable();
            $table->integer('bulan')->default(1);
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_employee')->nullable();
            $table->string('unit')->nullable();
            $table->string('kegiatan')->nullable();
            $table->decimal('fee', 15, 2)->default(0);
            $table->string('source')->nullable();
            $table->string('tanggal')->nullable();
            $table->string('status_approval')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kelas');
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('ekstrakurikulers')) {
        Schema::create('ekstrakurikulers', function (Blueprint $table) {
            $table->id();
            $table->string('nama_ekskul');
            $table->unsignedBigInteger('id_organization')->nullable();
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

    if (!Schema::hasTable('honor_bina_prestasi_akademik')) {
        Schema::create('honor_bina_prestasi_akademik', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_pelatih')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('honor_bina_prestasi_non_akademik')) {
        Schema::create('honor_bina_prestasi_non_akademik', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_pelatih')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('master_fee_bina_prestasi_akademik')) {
        Schema::create('master_fee_bina_prestasi_akademik', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->decimal('fee_pertemuan', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('master_fee_bina_prestasi_non_akademik')) {
        Schema::create('master_fee_bina_prestasi_non_akademik', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->decimal('fee_pertemuan', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rekap_honor_per_orangs')) {
        Schema::create('rekap_honor_per_orangs', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->integer('bulan')->default(1);
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->decimal('total_honor', 15, 2)->default(0);
            $table->decimal('dibayarkan', 15, 2)->nullable();
            $table->date('tanggal_dibayarkan')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('siswas')) {
        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap');
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('proker_is_ekskurs')) {
        Schema::create('proker_is_ekskurs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('proker_is_bina_prestasis')) {
        Schema::create('proker_is_bina_prestasis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('proker_is_pendalaman_materis')) {
        Schema::create('proker_is_pendalaman_materis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('mpp_teacher_assignments')) {
        Schema::create('mpp_teacher_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('employee_name')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kepala_unit')) {
        Schema::create('kepala_unit', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('ekstrakurikuler_ws4')) {
        Schema::create('ekstrakurikuler_ws4', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('extracurricular_id')->nullable();
            $table->string('extracurricular_name')->nullable();
            $table->integer('total_class')->default(0);
            $table->unsignedBigInteger('school_year_id')->nullable();
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->string('employee_name')->nullable();
            $table->string('position')->nullable();
            $table->timestamps();
        });
    }

    // Seed roles
    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);
    $roleKU = Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);

    $perm = Permission::firstOrCreate(['name' => 'View:TanggalPelaksanaanKegiatan', 'guard_name' => 'web']);
    $roleKU->givePermissionTo($perm);
});

test('HasRecordAccessControl scopes ProgramKerjaResource route binding to user organizations', function () {
    $orgA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));
    $orgB = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));

    $userA = User::create(['name' => 'Kepala SMP', 'email' => 'smp@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userA->assignRole('KEPALA_UNIT');
    $userA->organizations()->attach($orgA->id);

    $prokerA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker SMP', 'id_organization' => $orgA->id]));
    $prokerB = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker SMA', 'id_organization' => $orgB->id]));

    Auth::login($userA);

    $query = ProgramKerjaResource::getRecordRouteBindingEloquentQuery();

    expect($query->where('id', $prokerA->id)->exists())->toBeTrue();
    expect($query->where('id', $prokerB->id)->exists())->toBeFalse();
});

test('HasRecordAccessControl scopes TanggalPelaksanaanKegiatanResource via programKerja relation', function () {
    $orgA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SD']));
    $orgB = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'TK']));

    $userA = User::create(['name' => 'Kepala SD', 'email' => 'sd@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userA->assignRole('KEPALA_UNIT');
    $userA->organizations()->attach($orgA->id);

    $prokerA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker SD', 'id_organization' => $orgA->id]));
    $prokerB = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker TK', 'id_organization' => $orgB->id]));

    $eventA = TanggalPelaksanaanKegiatan::withoutEvents(fn() => TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Event SD', 'id_program_kerja' => $prokerA->id]));
    $eventB = TanggalPelaksanaanKegiatan::withoutEvents(fn() => TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Event TK', 'id_program_kerja' => $prokerB->id]));

    Auth::login($userA);

    $query = TanggalPelaksanaanKegiatanResource::getRecordRouteBindingEloquentQuery();

    expect($query->where('id', $eventA->id)->exists())->toBeTrue();
    expect($query->where('id', $eventB->id)->exists())->toBeFalse();
});

test('SUPER_ADMIN and PLH bypass HasRecordAccessControl', function () {
    $orgA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'Unit 1']));
    $orgB = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'Unit 2']));

    $admin = User::create(['name' => 'Admin User', 'email' => 'admin@yakobus.sch.id', 'password' => bcrypt('password')]);
    $admin->assignRole('SUPER_ADMIN');

    $prokerA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker 1', 'id_organization' => $orgA->id]));
    $prokerB = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker 2', 'id_organization' => $orgB->id]));

    Auth::login($admin);

    $query = ProgramKerjaResource::getRecordRouteBindingEloquentQuery();

    expect((clone $query)->count())->toBe(2);
    expect((clone $query)->where('id', $prokerA->id)->exists())->toBeTrue();
    expect((clone $query)->where('id', $prokerB->id)->exists())->toBeTrue();
});

test('QueryUtils access control correctly scopes table queries for KEPALA_UNIT vs SUPER_ADMIN', function () {
    $orgA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));
    $orgB = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));

    $userA = User::create(['name' => 'Kepala SMP', 'email' => 'smp2@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userA->assignRole('KEPALA_UNIT');
    $userA->organizations()->attach($orgA->id);

    $prokerA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker SMP', 'id_organization' => $orgA->id]));
    $prokerB = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker SMA', 'id_organization' => $orgB->id]));

    Auth::login($userA);

    $query = QueryUtils::applyAccessControl(ProgramKerja::query());

    expect($query->where('id', $prokerA->id)->exists())->toBeTrue();
    expect($query->where('id', $prokerB->id)->exists())->toBeFalse();
});

test('KEUANGAN bypasses HasRecordAccessControl', function () {
    $orgA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'Unit Keuangan 1']));
    $orgB = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'Unit Keuangan 2']));

    $keuangan = User::create(['name' => 'Finance User', 'email' => 'finance@yakobus.sch.id', 'password' => bcrypt('password')]);
    $keuangan->assignRole('KEUANGAN');

    $prokerA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker Fin 1', 'id_organization' => $orgA->id]));
    $prokerB = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker Fin 2', 'id_organization' => $orgB->id]));

    Auth::login($keuangan);

    $query = ProgramKerjaResource::getRecordRouteBindingEloquentQuery();

    expect((clone $query)->count())->toBe(2);
    expect((clone $query)->where('id', $prokerA->id)->exists())->toBeTrue();
    expect((clone $query)->where('id', $prokerB->id)->exists())->toBeTrue();
});

test('HasRecordAccessControl scopes KelasResource and EkstrakurikulerResource to user organizations', function () {
    $orgA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));
    $orgB = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));

    $userA = User::create(['name' => 'Kepala SMP', 'email' => 'smp_kelas@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userA->assignRole('KEPALA_UNIT');
    $userA->organizations()->attach($orgA->id);

    $kelasA = Kelas::withoutEvents(fn() => Kelas::create(['nama_kelas' => '7A', 'id_organization' => $orgA->id]));
    $kelasB = Kelas::withoutEvents(fn() => Kelas::create(['nama_kelas' => '10A', 'id_organization' => $orgB->id]));

    $ekskulA = Ekstrakurikuler::withoutEvents(fn() => Ekstrakurikuler::create(['nama_ekskul' => 'Pramuka SMP', 'id_organization' => $orgA->id]));
    $ekskulB = Ekstrakurikuler::withoutEvents(fn() => Ekstrakurikuler::create(['nama_ekskul' => 'Paskibra SMA', 'id_organization' => $orgB->id]));

    Auth::login($userA);

    $queryKelas = KelasResource::getRecordRouteBindingEloquentQuery();
    expect((clone $queryKelas)->where('id', $kelasA->id)->exists())->toBeTrue();
    expect((clone $queryKelas)->where('id', $kelasB->id)->exists())->toBeFalse();

    $queryEkskul = EkstrakurikulerResource::getRecordRouteBindingEloquentQuery();
    expect((clone $queryEkskul)->where('id', $ekskulA->id)->exists())->toBeTrue();
    expect((clone $queryEkskul)->where('id', $ekskulB->id)->exists())->toBeFalse();
});

test('HasRecordAccessControl and QueryUtils scope ProgramKerjaInvestasiResource to user organizations', function () {
    $orgA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));
    $orgB = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));

    $userA = User::create(['name' => 'Kepala SMP', 'email' => 'smp_invest@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userA->assignRole('KEPALA_UNIT');
    $userA->organizations()->attach($orgA->id);

    $prokerA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker Invest A', 'id_organization' => $orgA->id]));
    $prokerB = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker Invest B', 'id_organization' => $orgB->id]));

    $investA = ProgramKerjaInvestasi::withoutEvents(fn() => ProgramKerjaInvestasi::create(['id_program_kerja' => $prokerA->id]));
    $investB = ProgramKerjaInvestasi::withoutEvents(fn() => ProgramKerjaInvestasi::create(['id_program_kerja' => $prokerB->id]));

    Auth::login($userA);

    $query = ProgramKerjaInvestasiResource::getRecordRouteBindingEloquentQuery();
    expect((clone $query)->where('id', $investA->id)->exists())->toBeTrue();
    expect((clone $query)->where('id', $investB->id)->exists())->toBeFalse();

    $tableQuery = QueryUtils::applyAccessControl(ProgramKerjaInvestasi::query(), 'programKerja');
    expect((clone $tableQuery)->where('id', $investA->id)->exists())->toBeTrue();
    expect((clone $tableQuery)->where('id', $investB->id)->exists())->toBeFalse();
});

test('HasRecordAccessControl scopes AnggaranProgramKerjaResource to user organizations', function () {
    $orgA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));
    $orgB = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));

    $userA = User::create(['name' => 'Kepala SMP', 'email' => 'smp_anggaran@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userA->assignRole('KEPALA_UNIT');
    $userA->organizations()->attach($orgA->id);

    $prokerA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker Anggaran A', 'id_organization' => $orgA->id]));
    $prokerB = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker Anggaran B', 'id_organization' => $orgB->id]));

    $eventA = TanggalPelaksanaanKegiatan::withoutEvents(fn() => TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Event A', 'id_program_kerja' => $prokerA->id]));
    $eventB = TanggalPelaksanaanKegiatan::withoutEvents(fn() => TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Event B', 'id_program_kerja' => $prokerB->id]));

    $anggaranA = AnggaranProgramKerja::withoutEvents(fn() => AnggaranProgramKerja::create(['id_program_kerja' => $prokerA->id, 'id_tanggal_pelaksanaan_kegiatan' => $eventA->id, 'nominal' => 1000000]));
    $anggaranB = AnggaranProgramKerja::withoutEvents(fn() => AnggaranProgramKerja::create(['id_program_kerja' => $prokerB->id, 'id_tanggal_pelaksanaan_kegiatan' => $eventB->id, 'nominal' => 2000000]));

    Auth::login($userA);

    $queryAnggaran = AnggaranProgramKerjaResource::getRecordRouteBindingEloquentQuery();
    expect((clone $queryAnggaran)->where('id', $anggaranA->id)->exists())->toBeTrue();
    expect((clone $queryAnggaran)->where('id', $anggaranB->id)->exists())->toBeFalse();
});

test('HasRecordAccessControl scopes HonorBinaPrestasiAkademik and NonAkademik to user organizations', function () {
    $orgA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));
    $orgB = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));

    $userA = User::create(['name' => 'Kepala SMP', 'email' => 'smp_bp@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userA->assignRole('KEPALA_UNIT');
    $userA->organizations()->attach($orgA->id);

    $bpAkadA = HonorBinaPrestasiAkademik::withoutEvents(fn() => HonorBinaPrestasiAkademik::create(['id_organization' => $orgA->id, 'nama_kegiatan' => 'Olimpiade SMP']));
    $bpAkadB = HonorBinaPrestasiAkademik::withoutEvents(fn() => HonorBinaPrestasiAkademik::create(['id_organization' => $orgB->id, 'nama_kegiatan' => 'Olimpiade SMA']));

    $bpNonAkadA = HonorBinaPrestasiNonAkademik::withoutEvents(fn() => HonorBinaPrestasiNonAkademik::create(['id_organization' => $orgA->id, 'nama_kegiatan' => 'Futsal SMP']));
    $bpNonAkadB = HonorBinaPrestasiNonAkademik::withoutEvents(fn() => HonorBinaPrestasiNonAkademik::create(['id_organization' => $orgB->id, 'nama_kegiatan' => 'Futsal SMA']));

    Auth::login($userA);

    $queryAkad = HonorBinaPrestasiAkademikResource::getRecordRouteBindingEloquentQuery();
    expect((clone $queryAkad)->where('id', $bpAkadA->id)->exists())->toBeTrue();
    expect((clone $queryAkad)->where('id', $bpAkadB->id)->exists())->toBeFalse();

    $queryNonAkad = HonorBinaPrestasiNonAkademikResource::getRecordRouteBindingEloquentQuery();
    expect((clone $queryNonAkad)->where('id', $bpNonAkadA->id)->exists())->toBeTrue();
    expect((clone $queryNonAkad)->where('id', $bpNonAkadB->id)->exists())->toBeFalse();
});

test('HasRecordAccessControl and QueryUtils scope MasterFee, RekapHonor, Siswa, MPP, and KepalaUnit to user organizations', function () {
    $orgA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));
    $orgB = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));

    $userA = User::create(['name' => 'Kepala SMP', 'email' => 'smp_master@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userA->assignRole('KEPALA_UNIT');
    $userA->organizations()->attach($orgA->id);

    $feeAkadA = MasterFeeBinaPrestasiAkademik::withoutEvents(fn() => MasterFeeBinaPrestasiAkademik::create(['id_organization' => $orgA->id, 'nama_kegiatan' => 'Fee Akad SMP']));
    $feeAkadB = MasterFeeBinaPrestasiAkademik::withoutEvents(fn() => MasterFeeBinaPrestasiAkademik::create(['id_organization' => $orgB->id, 'nama_kegiatan' => 'Fee Akad SMA']));

    $feeNonAkadA = MasterFeeBinaPrestasiNonAkademik::withoutEvents(fn() => MasterFeeBinaPrestasiNonAkademik::create(['id_organization' => $orgA->id, 'nama_kegiatan' => 'Fee Non Akad SMP']));
    $feeNonAkadB = MasterFeeBinaPrestasiNonAkademik::withoutEvents(fn() => MasterFeeBinaPrestasiNonAkademik::create(['id_organization' => $orgB->id, 'nama_kegiatan' => 'Fee Non Akad SMA']));

    $rekapA = RekapHonorPerOrang::withoutEvents(fn() => RekapHonorPerOrang::create(['id_organization' => $orgA->id, 'nama' => 'Guru SMP']));
    $rekapB = RekapHonorPerOrang::withoutEvents(fn() => RekapHonorPerOrang::create(['id_organization' => $orgB->id, 'nama' => 'Guru SMA']));

    $siswaA = Siswa::withoutEvents(fn() => Siswa::create(['id_organization' => $orgA->id, 'nama_lengkap' => 'Siswa SMP']));
    $siswaB = Siswa::withoutEvents(fn() => Siswa::create(['id_organization' => $orgB->id, 'nama_lengkap' => 'Siswa SMA']));

    $mppA = MppTeacherAssignment::withoutEvents(fn() => MppTeacherAssignment::create(['id_organization' => $orgA->id, 'employee_name' => 'Guru SMP MPP']));
    $mppB = MppTeacherAssignment::withoutEvents(fn() => MppTeacherAssignment::create(['id_organization' => $orgB->id, 'employee_name' => 'Guru SMA MPP']));

    $kuA = KepalaUnit::withoutEvents(fn() => KepalaUnit::create(['id_organization' => $orgA->id]));
    $kuB = KepalaUnit::withoutEvents(fn() => KepalaUnit::create(['id_organization' => $orgB->id]));

    Auth::login($userA);

    expect((clone MasterFeeBinaPrestasiAkademikResource::getRecordRouteBindingEloquentQuery())->where('id', $feeAkadA->id)->exists())->toBeTrue()
        ->and((clone MasterFeeBinaPrestasiAkademikResource::getRecordRouteBindingEloquentQuery())->where('id', $feeAkadB->id)->exists())->toBeFalse();

    expect((clone MasterFeeBinaPrestasiNonAkademikResource::getRecordRouteBindingEloquentQuery())->where('id', $feeNonAkadA->id)->exists())->toBeTrue()
        ->and((clone MasterFeeBinaPrestasiNonAkademikResource::getRecordRouteBindingEloquentQuery())->where('id', $feeNonAkadB->id)->exists())->toBeFalse();

    expect((clone RekapHonorPerOrangResource::getRecordRouteBindingEloquentQuery())->where('id', $rekapA->id)->exists())->toBeTrue()
        ->and((clone RekapHonorPerOrangResource::getRecordRouteBindingEloquentQuery())->where('id', $rekapB->id)->exists())->toBeFalse();

    expect((clone SiswaResource::getRecordRouteBindingEloquentQuery())->where('id', $siswaA->id)->exists())->toBeTrue()
        ->and((clone SiswaResource::getRecordRouteBindingEloquentQuery())->where('id', $siswaB->id)->exists())->toBeFalse();

    expect((clone MppTeacherAssignmentResource::getRecordRouteBindingEloquentQuery())->where('id', $mppA->id)->exists())->toBeTrue()
        ->and((clone MppTeacherAssignmentResource::getRecordRouteBindingEloquentQuery())->where('id', $mppB->id)->exists())->toBeFalse();

    expect((clone KepalaUnitResource::getRecordRouteBindingEloquentQuery())->where('id', $kuA->id)->exists())->toBeTrue()
        ->and((clone KepalaUnitResource::getRecordRouteBindingEloquentQuery())->where('id', $kuB->id)->exists())->toBeFalse();
});

test('HasRecordAccessControl scopes ProkerIsEkskur to user organizations', function () {
    $orgA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));
    $orgB = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));

    $userA = User::create(['name' => 'Kepala SMP', 'email' => 'smp_proker_ekskur@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userA->assignRole('KEPALA_UNIT');
    $userA->organizations()->attach($orgA->id);

    $prokerA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'id_organization' => $orgA->id,
        'nama_program_kerja' => 'Proker Ekskur SMP',
    ]));

    $prokerB = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'id_organization' => $orgB->id,
        'nama_program_kerja' => 'Proker Ekskur SMA',
    ]));

    $ekskurA = ProkerIsEkskur::withoutEvents(fn() => ProkerIsEkskur::create([
        'id_program_kerja' => $prokerA->id,
    ]));

    $ekskurB = ProkerIsEkskur::withoutEvents(fn() => ProkerIsEkskur::create([
        'id_program_kerja' => $prokerB->id,
    ]));

    Auth::login($userA);

    $query = ProkerIsEkskurResource::getRecordRouteBindingEloquentQuery();
    expect((clone $query)->where('proker_is_ekskurs.id', $ekskurA->id)->exists())->toBeTrue()
        ->and((clone $query)->where('proker_is_ekskurs.id', $ekskurB->id)->exists())->toBeFalse();
});

test('HasRecordAccessControl scopes ProkerIsBinaPrestasi to user organizations', function () {
    $orgA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));
    $orgB = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));

    $userA = User::create(['name' => 'Kepala SMP', 'email' => 'smp_proker_binpres@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userA->assignRole('KEPALA_UNIT');
    $userA->organizations()->attach($orgA->id);

    $prokerA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'id_organization' => $orgA->id,
        'nama_program_kerja' => 'Proker Binpres SMP',
    ]));

    $prokerB = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'id_organization' => $orgB->id,
        'nama_program_kerja' => 'Proker Binpres SMA',
    ]));

    $binpresA = ProkerIsBinaPrestasi::withoutEvents(fn() => ProkerIsBinaPrestasi::create([
        'id_program_kerja' => $prokerA->id,
    ]));

    $binpresB = ProkerIsBinaPrestasi::withoutEvents(fn() => ProkerIsBinaPrestasi::create([
        'id_program_kerja' => $prokerB->id,
    ]));

    Auth::login($userA);

    $query = ProkerIsBinaPrestasiResource::getRecordRouteBindingEloquentQuery();
    expect((clone $query)->where('proker_is_bina_prestasis.id', $binpresA->id)->exists())->toBeTrue()
        ->and((clone $query)->where('proker_is_bina_prestasis.id', $binpresB->id)->exists())->toBeFalse();
});

test('HasRecordAccessControl scopes ProkerIsPendalamanMateri to user organizations', function () {
    $orgA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));
    $orgB = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));

    $userA = User::create(['name' => 'Kepala SMP', 'email' => 'smp_proker_pm@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userA->assignRole('KEPALA_UNIT');
    $userA->organizations()->attach($orgA->id);

    $prokerA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'id_organization' => $orgA->id,
        'nama_program_kerja' => 'Proker PM SMP',
    ]));

    $prokerB = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'id_organization' => $orgB->id,
        'nama_program_kerja' => 'Proker PM SMA',
    ]));

    $pmA = ProkerIsPendalamanMateri::withoutEvents(fn() => ProkerIsPendalamanMateri::create([
        'id_program_kerja' => $prokerA->id,
    ]));

    $pmB = ProkerIsPendalamanMateri::withoutEvents(fn() => ProkerIsPendalamanMateri::create([
        'id_program_kerja' => $prokerB->id,
    ]));

    Auth::login($userA);

    $query = ProkerIsPendalamanMateriResource::getRecordRouteBindingEloquentQuery();
    expect((clone $query)->where('proker_is_pendalaman_materis.id', $pmA->id)->exists())->toBeTrue()
        ->and((clone $query)->where('proker_is_pendalaman_materis.id', $pmB->id)->exists())->toBeFalse();
});

test('special roles PLH, KEUANGAN, and YAYASAN with assigned organization can access all projects across organizations', function () {
    Role::firstOrCreate(['name' => 'YAYASAN', 'guard_name' => 'web']);

    $orgYayasan = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'YAYASAN']));
    $orgSMP = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));
    $orgSMA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));

    $prokerSMP = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker SMP', 'id_organization' => $orgSMP->id]));
    $prokerSMA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Proker SMA', 'id_organization' => $orgSMA->id]));

    // 1. Test PLH user with organization (YAYASAN)
    $plhUser = User::create(['name' => 'PLH User', 'email' => 'plh_test@yakobus.sch.id', 'password' => bcrypt('password')]);
    $plhUser->assignRole('PLH');
    $plhUser->organizations()->attach($orgYayasan->id);

    Auth::login($plhUser);
    expect($plhUser->organizationId())->toBe($orgYayasan->id);

    $queryPlh = QueryUtils::applyAccessControl(ProgramKerja::query());
    expect((clone $queryPlh)->where('id', $prokerSMP->id)->exists())->toBeTrue()
        ->and((clone $queryPlh)->where('id', $prokerSMA->id)->exists())->toBeTrue();

    // 2. Test KEUANGAN user with organization (YAYASAN)
    $financeUser = User::create(['name' => 'Finance User', 'email' => 'finance_test@yakobus.sch.id', 'password' => bcrypt('password')]);
    $financeUser->assignRole('KEUANGAN');
    $financeUser->organizations()->attach($orgYayasan->id);

    Auth::login($financeUser);
    expect($financeUser->organizationId())->toBe($orgYayasan->id);

    $queryFinance = QueryUtils::applyAccessControl(ProgramKerja::query());
    expect((clone $queryFinance)->where('id', $prokerSMP->id)->exists())->toBeTrue()
        ->and((clone $queryFinance)->where('id', $prokerSMA->id)->exists())->toBeTrue();

    // 3. Test YAYASAN user with organization (YAYASAN)
    $yayasanUser = User::create(['name' => 'Yayasan User', 'email' => 'yayasan_test@yakobus.sch.id', 'password' => bcrypt('password')]);
    $yayasanUser->assignRole('YAYASAN');
    $yayasanUser->organizations()->attach($orgYayasan->id);

    Auth::login($yayasanUser);
    expect($yayasanUser->organizationId())->toBe($orgYayasan->id);

    $queryYayasan = QueryUtils::applyAccessControl(ProgramKerja::query());
    expect((clone $queryYayasan)->where('id', $prokerSMP->id)->exists())->toBeTrue()
        ->and((clone $queryYayasan)->where('id', $prokerSMA->id)->exists())->toBeTrue();

    // 4. Test KEPALA_UNIT is strictly restricted to their own organization
    $kuUser = User::create(['name' => 'Kepala SMP User', 'email' => 'ku_smp_test@yakobus.sch.id', 'password' => bcrypt('password')]);
    $kuUser->assignRole('KEPALA_UNIT');
    $kuUser->organizations()->attach($orgSMP->id);

    Auth::login($kuUser);
    expect($kuUser->organizationId())->toBe($orgSMP->id);

    $queryKu = QueryUtils::applyAccessControl(ProgramKerja::query());
    expect((clone $queryKu)->where('id', $prokerSMP->id)->exists())->toBeTrue()
        ->and((clone $queryKu)->where('id', $prokerSMA->id)->exists())->toBeFalse();
});

test('HasRecordAccessControl scopes getGlobalSearchEloquentQuery to user organizations', function () {
    $orgSMP = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMP']));
    $orgSMA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));

    $userSMP = User::create(['name' => 'Kepala SMP Global', 'email' => 'ku_smp_global@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userSMP->assignRole('KEPALA_UNIT');
    $userSMP->organizations()->attach($orgSMP->id);

    $prokerSMP = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Refleksi SMP', 'id_organization' => $orgSMP->id]));
    $prokerSMA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Refleksi SMA', 'id_organization' => $orgSMA->id]));

    $eventSMP = TanggalPelaksanaanKegiatan::withoutEvents(fn() => TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Refleksi Harian SMP', 'id_program_kerja' => $prokerSMP->id]));
    $eventSMA = TanggalPelaksanaanKegiatan::withoutEvents(fn() => TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Refleksi Harian SMA', 'id_program_kerja' => $prokerSMA->id]));

    $ws4SMP = EkstrakurikulerWs4::withoutEvents(fn() => EkstrakurikulerWs4::create(['id_organization' => $orgSMP->id, 'extracurricular_name' => 'Robotik SMP']));
    $ws4SMA = EkstrakurikulerWs4::withoutEvents(fn() => EkstrakurikulerWs4::create(['id_organization' => $orgSMA->id, 'extracurricular_name' => 'Robotik SMA']));

    Auth::login($userSMP);

    // 1. ProgramKerjaResource global search query
    $searchProker = ProgramKerjaResource::getGlobalSearchEloquentQuery();
    expect((clone $searchProker)->where('id', $prokerSMP->id)->exists())->toBeTrue()
        ->and((clone $searchProker)->where('id', $prokerSMA->id)->exists())->toBeFalse();

    // 2. TanggalPelaksanaanKegiatanResource global search query
    $searchEvent = TanggalPelaksanaanKegiatanResource::getGlobalSearchEloquentQuery();
    expect((clone $searchEvent)->where('id', $eventSMP->id)->exists())->toBeTrue()
        ->and((clone $searchEvent)->where('id', $eventSMA->id)->exists())->toBeFalse();

    // 3. EkstrakurikulerWs4Resource global search query
    $searchWs4 = EkstrakurikulerWs4Resource::getGlobalSearchEloquentQuery();
    expect((clone $searchWs4)->where('id', $ws4SMP->id)->exists())->toBeTrue()
        ->and((clone $searchWs4)->where('id', $ws4SMA->id)->exists())->toBeFalse();
});

test('getGlobalSearchResults respects ACL and prevents cross-unit data leakage', function () {
    $orgCCD = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'CCD']));
    $orgSMA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'SMA']));

    $userCCD = User::create(['name' => 'Head of CCD', 'email' => 'hd_ccd_test@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userCCD->assignRole('KEPALA_UNIT');
    $userCCD->organizations()->attach($orgCCD->id);

    $prokerCCD = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Refleksi Harian CCD', 'id_organization' => $orgCCD->id]));
    $prokerSMA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Refleksi Harian SMA', 'id_organization' => $orgSMA->id]));

    $eventCCD = TanggalPelaksanaanKegiatan::withoutEvents(fn() => TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Refleksi Harian TK KB', 'id_program_kerja' => $prokerCCD->id]));
    $eventSMA = TanggalPelaksanaanKegiatan::withoutEvents(fn() => TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Refleksi Harian Unit SMA', 'id_program_kerja' => $prokerSMA->id]));

    Auth::login($userCCD);

    $results = TanggalPelaksanaanKegiatanResource::getGlobalSearchResults('Refleksi Harian');

    $resultTitles = $results->map(fn($r) => $r->title)->all();
    expect($resultTitles)->toContain('Refleksi Harian TK KB')
        ->and($resultTitles)->not->toContain('Refleksi Harian Unit SMA');
});

test('SUPER_ADMIN bypasses global search ACL and retrieves results from all units', function () {
    $orgA = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'Unit A']));
    $orgB = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'Unit B']));

    $superAdmin = User::create(['name' => 'Global Admin', 'email' => 'global_admin@yakobus.sch.id', 'password' => bcrypt('password')]);
    $superAdmin->assignRole('SUPER_ADMIN');

    $prokerA = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Olimpiade Unit A', 'id_organization' => $orgA->id]));
    $prokerB = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Olimpiade Unit B', 'id_organization' => $orgB->id]));

    Auth::login($superAdmin);

    $query = ProgramKerjaResource::getGlobalSearchEloquentQuery();
    expect((clone $query)->where('id', $prokerA->id)->exists())->toBeTrue()
        ->and((clone $query)->where('id', $prokerB->id)->exists())->toBeTrue();
});

test('Global search result details include Unit and Project details properly', function () {
    $org = Organization::withoutEvents(fn() => Organization::create(['nama_organization' => 'CCD']));
    $proker = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['nama_program_kerja' => 'Refleksi Harian', 'id_organization' => $org->id]));
    $event = TanggalPelaksanaanKegiatan::withoutEvents(fn() => TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Refleksi Harian TK', 'id_program_kerja' => $proker->id]));

    $eventDetails = TanggalPelaksanaanKegiatanResource::getGlobalSearchResultDetails($event);
    expect($eventDetails)->toHaveKey('Unit', 'CCD')
        ->and($eventDetails)->toHaveKey('Project', 'Refleksi Harian');

    $prokerDetails = ProgramKerjaResource::getGlobalSearchResultDetails($proker);
    expect($prokerDetails)->toHaveKey('Unit', 'CCD');
});








