<?php

use App\Filament\Widgets\Monitoring\MonitoringStatsOverview;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Scorecard\MonitoringScorecardDetailHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Model::unguard();
    Cache::flush();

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
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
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

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->double('anggaran_event_peserta_didik')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_tampilkan')->default(true);
            $table->boolean('is_tampilkan_di_dashboard')->default(true);
            $table->boolean('is_pendidikan')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('organizations')) {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->double('anggaran_event_peserta_didik')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_tampilkan')->default(true);
            $table->boolean('is_tampilkan_di_dashboard')->default(true);
            $table->boolean('is_pendidikan')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('organization_id')->nullable();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee_organization')) {
        Schema::create('employee_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->unsignedBigInteger('organization_id')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('jenjang')) {
        Schema::create('jenjang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kelas')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('siswas')) {
        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employees')) {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('indikator_outcome')) {
        Schema::create('indikator_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->string('indikator_outcome')->nullable();
            $table->string('target')->nullable();
            $table->string('aktual')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('indikator_outcomes')) {
        Schema::create('indikator_outcomes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->string('indikator_outcome')->nullable();
            $table->string('target')->nullable();
            $table->string('aktual')->nullable();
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
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->integer('status_approval')->default(1);
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('kode_outcome')->nullable();
            $table->string('outcome')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('indikator_outcome')) {
        Schema::create('indikator_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->string('indikator_outcome')->nullable();
            $table->string('target')->nullable();
            $table->string('aktual')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->integer('frekuensi')->default(0);
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamp('lpj_submitted_at')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('bi_weekly_dates')) {
        Schema::create('bi_weekly_dates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('hari1')->nullable();
            $table->string('hari2')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta')) {
        Schema::create('sasaran_peserta', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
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
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->double('total_budget_line')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('output_kunci_frekuensi_kegiatans')) {
        Schema::create('output_kunci_frekuensi_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('output_kunci')->nullable();
            $table->string('target')->nullable();
            $table->string('aktual')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_peserta_event_frekuensis')) {
        Schema::create('rincian_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('nama_peserta')->nullable();
            $table->boolean('kehadiran')->default(false);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('peran_panitias')) {
        Schema::create('peran_panitias', function (Blueprint $table) {
            $table->id();
            $table->string('peran_panitia')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('panitia_event_frekuensis')) {
        Schema::create('panitia_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_peran_panitia')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor_panitia_frekuensis')) {
        Schema::create('aktor_panitia_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_panitia_frekuensi_event')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->boolean('kehadiran')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('linimasa_program_kerja')) {
        Schema::create('linimasa_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
            $table->string('input_phase')->nullable();
            $table->integer('status')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('linimasa_event_frekuensis')) {
        Schema::create('linimasa_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
            $table->string('input_phase')->nullable();
            $table->integer('status')->default(0);
            $table->timestamps();
        });
    }
});

it('mounts MonitoringStatsOverview widget and renders stats successfully for Super Admin', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Super Admin', 'email' => 'superadmin@test.com']);
    $user->assignRole($role);
    $this->actingAs($user);

    $pk = ProgramKerja::create([
        'id_organization'     => $org->id,
        'id_tahun_pelajaran'  => $tp->id,
        'nama_program_kerja'  => 'Proker Monitoring 1',
        'kode_program_kerja'  => 'PM-01',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja'         => $pk->id,
        'nama_kegiatan'            => 'Event Monitoring 1',
        'tanggal_mulai_kegiatan'   => '2026-09-01',
        'tanggal_selesai_kegiatan' => '2026-09-02',
        'frekuensi'                => 0,
    ]);

    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai'                   => '2026-09-01',
        'tanggal_selesai'                 => '2026-09-02',
    ]);

    Livewire::test(MonitoringStatsOverview::class)
        ->assertStatus(200)
        ->assertSee('Total Project')
        ->assertSee('Total Event')
        ->assertSee('Ketercapaian Outcome')
        ->assertSee('Ketercapaian Output')
        ->assertSee('Partisipasi Peserta');
});

it('has viewMonitoringDetail action defined on MonitoringStatsOverview', function () {
    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Super Admin', 'email' => 'superadmin2@test.com']);
    $user->assignRole($role);
    $this->actingAs($user);

    Livewire::test(MonitoringStatsOverview::class)
        ->assertActionExists('viewMonitoringDetail');
});

it('renders monitoring modal blade view cleanly for all metric keys without errors', function (string $key) {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Super Admin', 'email' => "admin_{$key}@test.com"]);
    $user->assignRole($role);
    $this->actingAs($user);

    $pk = ProgramKerja::create([
        'id_organization'     => $org->id,
        'id_tahun_pelajaran'  => $tp->id,
        'nama_program_kerja'  => 'Proker Uji Modal',
        'kode_program_kerja'  => 'PUM-01',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja'         => $pk->id,
        'nama_kegiatan'            => 'Event Uji Modal',
        'tanggal_mulai_kegiatan'   => '2026-09-01',
        'tanggal_selesai_kegiatan' => '2026-09-02',
        'frekuensi'                => 0,
    ]);

    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai'                   => '2026-09-01',
        'tanggal_selesai'                 => '2026-09-02',
    ]);

    $data = MonitoringScorecardDetailHelper::getDetailData($key, ['organization_id' => (string) $org->id, 'tahun_pelajaran' => (string) $tp->id]);

    $html = view('filament.widgets.monitoring.monitoring-scorecard-detail-modal', ['data' => $data])->render();

    expect($html)->toBeString()
        ->and($html)->toContain('msc-modal-container');
})->with([
    'total_project',
    'total_event',
    'capaian_outcome',
    'capaian_output',
    'partisipasi_peserta',
    'sebaran_fase',
    'keterlibatan_panitia',
    'unknown_key',
]);

it('isolates multi-tenant data in MonitoringScorecardDetailHelper for unit restricted roles', function () {
    $org1 = Organization::create(['nama_organization' => 'Unit SMA']);
    $org2 = Organization::create(['nama_organization' => 'Unit SMP']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $roleKu = Role::create(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    $userKu = User::create(['name' => 'Kepala Unit SMA', 'email' => 'ku_sma@test.com']);
    $userKu->assignRole($roleKu);
    $userKu->organizations()->attach($org1->id);

    $this->actingAs($userKu);

    // Project unit 1
    ProgramKerja::create([
        'id_organization'     => $org1->id,
        'id_tahun_pelajaran'  => $tp->id,
        'nama_program_kerja'  => 'Proker Unit SMA',
        'kode_program_kerja'  => 'SMA-01',
    ]);

    // Project unit 2
    ProgramKerja::create([
        'id_organization'     => $org2->id,
        'id_tahun_pelajaran'  => $tp->id,
        'nama_program_kerja'  => 'Proker Unit SMP',
        'kode_program_kerja'  => 'SMP-01',
    ]);

    $data = MonitoringScorecardDetailHelper::getDetailData('total_project', ['tahun_pelajaran' => (string) $tp->id]);

    expect($data['projects'])->toHaveCount(1)
        ->and($data['projects'][0]['nama_proker'])->toBe('Proker Unit SMA');
});

it('filters events and scorecard metrics based on status_selesai (lpj_submitted_at)', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Super Admin', 'email' => 'admin_status_filter@test.com']);
    $user->assignRole($role);
    $this->actingAs($user);

    $pk = ProgramKerja::create([
        'id_organization'     => $org->id,
        'id_tahun_pelajaran'  => $tp->id,
        'nama_program_kerja'  => 'Proker Uji Status Selesai',
        'kode_program_kerja'  => 'PUSS-01',
    ]);

    // Event 1: Belum submit LPJ (Belum Selesai)
    $eventActive = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja'         => $pk->id,
        'nama_kegiatan'            => 'Event Aktif Berjalan',
        'tanggal_mulai_kegiatan'   => '2026-09-01',
        'tanggal_selesai_kegiatan' => '2026-09-02',
        'frekuensi'                => 0,
    ]);
    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventActive->id,
        'tanggal_mulai'                   => '2026-09-01',
        'tanggal_selesai'                 => '2026-09-02',
        'lpj_submitted_at'                => null,
    ]);

    // Event 2: Sudah submit LPJ (Selesai)
    $eventCompleted = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja'         => $pk->id,
        'nama_kegiatan'            => 'Event Sudah Submit LPJ',
        'tanggal_mulai_kegiatan'   => '2026-08-01',
        'tanggal_selesai_kegiatan' => '2026-08-02',
        'frekuensi'                => 0,
    ]);
    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventCompleted->id,
        'tanggal_mulai'                   => '2026-08-01',
        'tanggal_selesai'                 => '2026-08-02',
        'lpj_submitted_at'                => '2026-08-05 10:00:00',
    ]);

    // 1. Sembunyikan yang sudah selesai (status_selesai = belum_selesai)
    $dataActive = MonitoringScorecardDetailHelper::getDetailData('total_event', [
        'tahun_pelajaran' => (string) $tp->id,
        'status_selesai'  => 'belum_selesai',
    ]);
    expect($dataActive['events'])->toHaveCount(1)
        ->and($dataActive['events'][0]['nama_kegiatan'])->toBe('Event Aktif Berjalan');

    // 2. Hanya yang sudah selesai (status_selesai = selesai)
    $dataCompleted = MonitoringScorecardDetailHelper::getDetailData('total_event', [
        'tahun_pelajaran' => (string) $tp->id,
        'status_selesai'  => 'selesai',
    ]);
    expect($dataCompleted['events'])->toHaveCount(1)
        ->and($dataCompleted['events'][0]['nama_kegiatan'])->toBe('Event Sudah Submit LPJ');

    // 3. Semua status (status_selesai = all)
    $dataAll = MonitoringScorecardDetailHelper::getDetailData('total_event', [
        'tahun_pelajaran' => (string) $tp->id,
        'status_selesai'  => 'all',
    ]);
    expect($dataAll['events'])->toHaveCount(2);
});

