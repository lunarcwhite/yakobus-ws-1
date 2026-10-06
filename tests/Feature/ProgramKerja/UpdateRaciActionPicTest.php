<?php

namespace Tests\Feature\ProgramKerja;

use App\Filament\Actions\UpdateRaciAction;
use App\Models\Aktor;
use App\Models\Darci;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\Peran;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\User;
use App\Slug\PicProject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UpdateRaciActionPicTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Model::unguard();

        if (!Schema::hasTable('organization')) {
            Schema::create('organization', function (Blueprint $table) {
                $table->id();
                $table->string('nama_organization')->nullable();
                $table->string('nama_organization_full')->nullable();
                $table->string('kategori')->nullable();
                $table->decimal('anggaran_organization', 15, 2)->default(0);
                $table->integer('jumlah_siswa')->default(0);
                $table->decimal('anggaran_per_siswa', 15, 2)->default(0);
                $table->decimal('anggaran_event_peserta_didik', 15, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tahun_pelajaran')) {
            Schema::create('tahun_pelajaran', function (Blueprint $table) {
                $table->id();
                $table->string('tahun_pelajaran');
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->boolean('is_active')->default(false);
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
                $table->unsignedBigInteger('id_employee_ws4')->nullable();
                $table->string('employee_id')->nullable();
                $table->string('nama')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('email')->nullable();
                $table->string('unit')->nullable();
                $table->string('mobile_phone')->nullable();
                $table->string('job_position')->nullable();
                $table->string('job_level')->nullable();
                $table->string('employment_status')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('employee_organization')) {
            Schema::create('employee_organization', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_employee');
                $table->unsignedBigInteger('id_organization');
                $table->timestamps();
                $table->unique(['id_employee', 'id_organization']);
            });
        }

        if (!Schema::hasTable('program_kerja')) {
            Schema::create('program_kerja', function (Blueprint $table) {
                $table->id();
                $table->string('nama_program_kerja');
                $table->string('kode_program_kerja')->nullable();
                $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
                $table->unsignedBigInteger('id_organization')->nullable();
                $table->integer('status_input_project')->default(1);
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('darci')) {
            Schema::create('darci', function (Blueprint $table) {
                $table->id();
                $table->string('darci');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('peran')) {
            Schema::create('peran', function (Blueprint $table) {
                $table->id();
                $table->string('peran');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('aktor')) {
            Schema::create('aktor', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja')->nullable();
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->unsignedBigInteger('id_darci')->nullable();
                $table->unsignedBigInteger('id_peran')->nullable();
                $table->string('unit_bagian_terkait')->nullable();
                $table->string('keterangan')->nullable();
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

        if (!Schema::hasTable('outcome')) {
            Schema::create('outcome', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja')->nullable();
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
                $table->unique(['name', 'guard_name']);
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

        if (!Schema::hasTable('model_has_roles')) {
            Schema::create('model_has_roles', function (Blueprint $table) {
                $table->unsignedBigInteger('role_id');
                $table->string('model_type');
                $table->unsignedBigInteger('model_id');
                $table->primary(['role_id', 'model_id', 'model_type']);
            });
        }

        Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'PIC_EVENT', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    }

    public function test_update_raci_creates_user_and_assigns_pic_role_when_assigning_pic_project(): void
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin_raci@mail.com',
            'password' => bcrypt('password'),
        ]);
        $admin->assignRole('SUPER_ADMIN');

        $tp = TahunPelajaran::create([
            'tahun_pelajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $org = Organization::create([
            'nama_organization' => 'Unit SMP',
        ]);

        $proker = ProgramKerja::create([
            'nama_program_kerja' => 'Project Sains SMP',
            'id_tahun_pelajaran' => $tp->id,
            'id_organization' => $org->id,
        ]);

        $darciR = Darci::create(['darci' => 'Responsible']);
        $darciA = Darci::create(['darci' => 'Accountable']);
        $peranPic = Peran::create(['peran' => 'PIC Project']);

        $newEmp = Employee::create([
            'nama' => 'AHMAD KURNIAWAN',
            'email' => 'ahmad_kurniawan@mail.com',
            'unit' => 'Unit SMP',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        $action = UpdateRaciAction::make();
        $action->record($proker);

        $data = [
            'aktor' => [
                [
                    'id_employee' => $newEmp->id,
                    'id_darci' => $darciR->id,
                    'id_peran' => $peranPic->id,
                    'unit_bagian_terkait' => 'Unit SMP',
                    'keterangan' => 'PIC Project Baru',
                ]
            ]
        ];

        $action->call(['data' => $data]);

        // Verifikasi record aktor tersimpan
        $this->assertDatabaseHas('aktor', [
            'id_program_kerja' => $proker->id,
            'id_employee' => $newEmp->id,
            'id_peran' => $peranPic->id,
        ]);

        // Verifikasi employee ditautkan ke user baru
        $newEmp->refresh();
        $this->assertNotNull($newEmp->user_id, 'User ID pada Employee harus terisi');

        $createdUser = User::find($newEmp->user_id);
        $this->assertNotNull($createdUser);
        $this->assertEquals('AHMAD KURNIAWAN', $createdUser->name);
        $this->assertTrue($createdUser->hasRole('PIC'), 'User baru harus memiliki role PIC');
        $this->assertTrue($createdUser->organizations->contains('id', $org->id), 'Organisasi harus tersinkronisasi ke user');
    }

    public function test_update_raci_assigns_pic_role_to_existing_user(): void
    {
        $admin = User::create([
            'name' => 'Super Admin 2',
            'email' => 'admin_raci2@mail.com',
            'password' => bcrypt('password'),
        ]);
        $admin->assignRole('SUPER_ADMIN');

        $tp = TahunPelajaran::create([
            'tahun_pelajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $org = Organization::create([
            'nama_organization' => 'Unit SMA',
        ]);

        $proker = ProgramKerja::create([
            'nama_program_kerja' => 'Project Olimpiade SMA',
            'id_tahun_pelajaran' => $tp->id,
            'id_organization' => $org->id,
        ]);

        $darciR = Darci::create(['darci' => 'Responsible']);
        $peranPic = Peran::firstOrCreate(['peran' => 'PIC Project']);

        $existingUser = User::create([
            'name' => 'BUDI SANTOSO',
            'email' => 'budi_santoso@mail.com',
            'password' => bcrypt('password'),
        ]);

        $existingEmp = Employee::create([
            'nama' => 'BUDI SANTOSO',
            'email' => 'budi_santoso@mail.com',
            'user_id' => $existingUser->id,
            'unit' => 'Unit SMA',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        $action = UpdateRaciAction::make();
        $action->record($proker);

        $data = [
            'aktor' => [
                [
                    'id_employee' => $existingEmp->id,
                    'id_darci' => $darciR->id,
                    'id_peran' => $peranPic->id,
                    'unit_bagian_terkait' => 'Unit SMA',
                    'keterangan' => 'PIC Project',
                ]
            ]
        ];

        $action->call(['data' => $data]);

        $existingUser->refresh();
        $this->assertTrue($existingUser->hasRole('PIC'), 'User lama yang di-assign PIC Project harus mendapatkan role PIC');
    }

    public function test_update_raci_does_not_create_user_for_non_pic_role(): void
    {
        $admin = User::create([
            'name' => 'Super Admin 3',
            'email' => 'admin_raci3@mail.com',
            'password' => bcrypt('password'),
        ]);
        $admin->assignRole('SUPER_ADMIN');

        $tp = TahunPelajaran::create([
            'tahun_pelajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $org = Organization::create([
            'nama_organization' => 'Unit TK',
        ]);

        $proker = ProgramKerja::create([
            'nama_program_kerja' => 'Project Pentas Seni TK',
            'id_tahun_pelajaran' => $tp->id,
            'id_organization' => $org->id,
        ]);

        $darciC = Darci::create(['darci' => 'Consulted']);
        $peranAnggota = Peran::create(['peran' => 'Anggota']);

        $empNonPic = Employee::create([
            'nama' => 'DEWI LESTARI',
            'email' => 'dewi_lestari@mail.com',
            'unit' => 'Unit TK',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        $action = UpdateRaciAction::make();
        $action->record($proker);

        $data = [
            'aktor' => [
                [
                    'id_employee' => $empNonPic->id,
                    'id_darci' => $darciC->id,
                    'id_peran' => $peranAnggota->id,
                    'unit_bagian_terkait' => 'Unit TK',
                    'keterangan' => 'Hanya anggota biasa',
                ]
            ]
        ];

        $action->call(['data' => $data]);

        $empNonPic->refresh();
        $this->assertNull($empNonPic->user_id, 'Pegawai dengan peran non-PIC tidak boleh otomatis dibuatkan user');
    }
}
