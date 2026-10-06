<?php

namespace Tests\Feature\Event;

use App\Filament\Pages\Event\MonitoringEvent;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MonitoringEventPicTest extends TestCase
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

        if (!Schema::hasTable('program_kerja')) {
            Schema::create('program_kerja', function (Blueprint $table) {
                $table->id();
                $table->string('nama_program_kerja')->nullable();
                $table->string('kode_program_kerja')->nullable();
                $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
                $table->unsignedBigInteger('id_organization')->nullable();
                $table->integer('status_input_project')->default(1);
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
            Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja')->nullable();
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->string('nama_kegiatan')->nullable();
                $table->string('nama_sub_kegiatan')->nullable();
                $table->date('tanggal_mulai_kegiatan')->nullable();
                $table->date('tanggal_selesai_kegiatan')->nullable();
                $table->time('jam_mulai')->nullable();
                $table->time('jam_selesai')->nullable();
                $table->unsignedTinyInteger('frekuensi')->default(0);
                $table->unsignedTinyInteger('is_active')->default(1);
                $table->string('lokasi_kegiatan')->nullable();
                $table->boolean('pelaksanaan_termasuk_hari_weekend')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
            Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->time('jam_mulai')->nullable();
                $table->time('jam_selesai')->nullable();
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

        if (!Schema::hasTable('siswas')) {
            Schema::create('siswas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_organization')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('kelas')) {
            Schema::create('kelas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_jenjang')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
            Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_tgl_event')->nullable();
                $table->unsignedBigInteger('id_jenjang')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('anggaran_program_kerja')) {
            Schema::create('anggaran_program_kerja', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                $table->decimal('total_budget_line', 15, 2)->default(0);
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

        Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'PIC_EVENT', 'guard_name' => 'web']);
        $kuRole = Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'UNIT', 'guard_name' => 'web']);

        $viewPerm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'View:MonitoringEvent', 'guard_name' => 'web']);
        $kuRole->givePermissionTo($viewPerm);
    }

    public function test_monitoring_event_ubah_pic_creates_user_and_syncs_frequencies(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin_test@mail.com',
            'password' => bcrypt('password'),
        ]);
        $admin->assignRole('SUPER_ADMIN');

        $tp = TahunPelajaran::create([
            'tahun_pelajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $org = Organization::create([
            'nama_organization' => 'Daycare Unit',
        ]);

        $proker = ProgramKerja::create([
            'nama_program_kerja' => 'Program Test',
            'id_tahun_pelajaran' => $tp->id,
            'id_organization' => $org->id,
        ]);

        $event = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Event Konsultasi',
            'tanggal_mulai_kegiatan' => '2026-11-20',
            'tanggal_selesai_kegiatan' => '2026-11-20',
        ]);

        $tf1 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-11-20',
            'tanggal_selesai' => '2026-11-20',
            'id_employee' => null,
        ]);

        $newEmp = Employee::create([
            'nama' => 'SITI NURHALIZA TEST',
            'email' => 'siti_test@mail.com',
            'unit' => 'Daycare Unit',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(MonitoringEvent::class)
            ->callTableAction('ubah_pic', $event, [
                'id_employee' => $newEmp->id,
            ]);

        $event->refresh();
        $this->assertEquals($newEmp->id, $event->id_employee);

        $newEmp->refresh();
        $this->assertNotNull($newEmp->user_id);

        $createdUser = User::find($newEmp->user_id);
        $this->assertNotNull($createdUser);
        $this->assertEquals('SITI NURHALIZA TEST', $createdUser->name);
        $this->assertTrue($createdUser->hasRole('PIC'));
        $this->assertTrue($createdUser->hasRole('PIC_EVENT'));

        $tf1->refresh();
        $this->assertEquals($newEmp->id, $tf1->id_employee);
    }

    public function test_monitoring_event_ubah_pic_with_existing_user_assigns_roles_and_syncs(): void
    {
        $admin = User::create([
            'name' => 'Admin User 2',
            'email' => 'admin_test2@mail.com',
            'password' => bcrypt('password'),
        ]);
        $admin->assignRole('SUPER_ADMIN');

        $tp = TahunPelajaran::create([
            'tahun_pelajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $org = Organization::create([
            'nama_organization' => 'Unit SD',
        ]);

        $proker = ProgramKerja::create([
            'nama_program_kerja' => 'Program SD Test',
            'id_tahun_pelajaran' => $tp->id,
            'id_organization' => $org->id,
        ]);

        $event = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Event SD',
            'tanggal_mulai_kegiatan' => '2026-12-01',
            'tanggal_selesai_kegiatan' => '2026-12-01',
        ]);

        $tf = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-01',
            'id_employee' => null,
        ]);

        $existingUser = User::create([
            'name' => 'GURU SD',
            'email' => 'gurusd@mail.com',
            'password' => bcrypt('password'),
        ]);

        $existingEmp = Employee::create([
            'nama' => 'GURU SD',
            'email' => 'gurusd@mail.com',
            'user_id' => $existingUser->id,
            'unit' => 'Unit SD',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(MonitoringEvent::class)
            ->callTableAction('ubah_pic', $event, [
                'id_employee' => $existingEmp->id,
            ]);

        $event->refresh();
        $this->assertEquals($existingEmp->id, $event->id_employee);

        $existingUser->refresh();
        $this->assertTrue($existingUser->hasRole('PIC'));
        $this->assertTrue($existingUser->hasRole('PIC_EVENT'));

        $tf->refresh();
        $this->assertEquals($existingEmp->id, $tf->id_employee);
    }

    public function test_monitoring_event_shows_non_active_events_for_unit_users_and_filters_properly(): void
    {
        $tp = TahunPelajaran::create([
            'tahun_pelajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $org = Organization::create([
            'nama_organization' => 'Unit Daycare',
        ]);

        $kepalaUnit = User::create([
            'name' => 'Kepala Unit Daycare',
            'email' => 'ku_daycare@mail.com',
            'password' => bcrypt('password'),
        ]);
        $kepalaUnit->assignRole('KEPALA_UNIT');
        $kepalaUnit->organizations()->attach($org->id);

        $proker = ProgramKerja::create([
            'nama_program_kerja' => 'Program Daycare 2026',
            'id_tahun_pelajaran' => $tp->id,
            'id_organization' => $org->id,
        ]);

        $activeEvent = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Event Aktif Daycare',
            'tanggal_mulai_kegiatan' => '2026-11-01',
            'tanggal_selesai_kegiatan' => '2026-11-01',
            'is_active' => \App\Enums\StatusActiveEvent::ACTIVE,
        ]);

        $nonActiveEvent = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Event Nonaktif Daycare',
            'tanggal_mulai_kegiatan' => '2026-11-05',
            'tanggal_selesai_kegiatan' => '2026-11-05',
            'is_active' => \App\Enums\StatusActiveEvent::NON_ACTIVE,
        ]);

        $this->actingAs($kepalaUnit);

        // 1. Secara default (Semua Status), kedua event harus dapat dilihat oleh Kepala Unit
        $component = Livewire::test(MonitoringEvent::class);
        $records = $component->instance()->getTableRecords();
        $this->assertTrue($records->contains('id', $activeEvent->id), 'Event aktif harus muncul');
        $this->assertTrue($records->contains('id', $nonActiveEvent->id), 'Event nonaktif harus muncul untuk pengguna unit');

        // 2. Filter Status = false (Hanya Event Nonaktif)
        $componentNonActive = Livewire::test(MonitoringEvent::class)
            ->filterTable('is_active', false);
        $recordsNonActive = $componentNonActive->instance()->getTableRecords();
        $this->assertFalse($recordsNonActive->contains('id', $activeEvent->id));
        $this->assertTrue($recordsNonActive->contains('id', $nonActiveEvent->id));

        // 3. Filter Status = true (Hanya Event Aktif)
        $componentActive = Livewire::test(MonitoringEvent::class)
            ->filterTable('is_active', true);
        $recordsActive = $componentActive->instance()->getTableRecords();
        $this->assertTrue($recordsActive->contains('id', $activeEvent->id));
        $this->assertFalse($recordsActive->contains('id', $nonActiveEvent->id));
    }
}
