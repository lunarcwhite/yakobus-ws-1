<?php

namespace Tests\Unit\Scorecard;

use App\Models\AktorPanitiaFrekuensi;
use App\Models\Employee;
use App\Models\IndikatorOutcome;
use App\Models\Organization;
use App\Models\Outcome;
use App\Models\OutputKunciFrekuensiKegiatan;
use App\Models\PanitiaEventFrekuensi;
use App\Models\PeranPanitia;
use App\Models\ProgramKerja;
use App\Models\RincianPesertaEventFrekuensi;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Scorecard\MonitoringScorecardDetailHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class);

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

    if (!Schema::hasTable('peran')) {
        Schema::create('peran', function (Blueprint $table) {
            $table->id();
            $table->string('peran')->nullable();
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
            $table->text('keterangan')->nullable();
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
            $table->integer('status_perencanaan')->nullable();
            $table->integer('status_persiapan')->nullable();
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

it('returns correct structure and data for total_project key', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Super Admin', 'email' => 'admin@test.com']);
    $user->assignRole($role);
    $this->actingAs($user);

    ProgramKerja::create([
        'id_organization'     => $org->id,
        'id_tahun_pelajaran'  => $tp->id,
        'nama_program_kerja'  => 'Proker Kepemimpinan OSIS',
        'kode_program_kerja'  => 'PK-01',
        'status_approval'     => 4, // DIAPPROVE_PLH
    ]);

    $data = MonitoringScorecardDetailHelper::getDetailData('total_project', ['organization_id' => (string) $org->id, 'tahun_pelajaran' => (string) $tp->id]);

    expect($data)->toBeArray()
        ->and($data['type'])->toBe('total_project')
        ->and($data['title'])->toContain('Program Kerja')
        ->and($data['kpis'])->toBeArray()
        ->and($data['projects'])->toHaveCount(1)
        ->and($data['projects'][0]['nama_proker'])->toBe('Proker Kepemimpinan OSIS');
});

it('returns correct structure for total_event key', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMP']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Super Admin', 'email' => 'admin@test.com']);
    $user->assignRole($role);
    $this->actingAs($user);

    $pk = ProgramKerja::create([
        'id_organization'     => $org->id,
        'id_tahun_pelajaran'  => $tp->id,
        'nama_program_kerja'  => 'Proker Sains',
        'kode_program_kerja'  => 'PK-02',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja'         => $pk->id,
        'nama_kegiatan'            => 'Olimpiade Sains SMP',
        'tanggal_mulai_kegiatan'   => '2026-09-10',
        'tanggal_selesai_kegiatan' => '2026-09-12',
        'frekuensi'                => 0,
    ]);

    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai'                   => '2026-09-10',
        'tanggal_selesai'                 => '2026-09-12',
    ]);

    $data = MonitoringScorecardDetailHelper::getDetailData('total_event', ['organization_id' => (string) $org->id, 'tahun_pelajaran' => (string) $tp->id]);

    expect($data)->toBeArray()
        ->and($data['type'])->toBe('total_event')
        ->and($data['events'])->toHaveCount(1)
        ->and($data['events'][0]['nama_kegiatan'])->toBe('Olimpiade Sains SMP');
});

it('returns correct structure for capaian_outcome key', function () {
    $org = Organization::create(['nama_organization' => 'Unit SD']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Super Admin', 'email' => 'admin@test.com']);
    $user->assignRole($role);
    $this->actingAs($user);

    $pk = ProgramKerja::create([
        'id_organization'     => $org->id,
        'id_tahun_pelajaran'  => $tp->id,
        'nama_program_kerja'  => 'Peningkatan Literasi',
        'kode_program_kerja'  => 'PK-03',
    ]);

    $outcome = Outcome::create([
        'id_program_kerja' => $pk->id,
        'kode_outcome'     => 'OUT-01',
        'outcome'          => 'Peningkatan Minat Baca',
    ]);

    IndikatorOutcome::create([
        'id_outcome'        => $outcome->id,
        'indikator_outcome' => 'Indeks Minat Baca Siswa',
        'target'            => '85%',
        'aktual'            => '90%',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja'         => $pk->id,
        'nama_kegiatan'            => 'Bulan Bahasa & Literasi',
        'tanggal_mulai_kegiatan'   => '2026-10-01',
        'tanggal_selesai_kegiatan' => '2026-10-05',
        'frekuensi'                => 0,
    ]);

    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai'                   => '2026-10-01',
        'tanggal_selesai'                 => '2026-10-05',
    ]);

    $data = MonitoringScorecardDetailHelper::getDetailData('capaian_outcome', ['organization_id' => (string) $org->id, 'tahun_pelajaran' => (string) $tp->id]);

    expect($data)->toBeArray()
        ->and($data['type'])->toBe('capaian_outcome')
        ->and($data['outcomes'])->toHaveCount(1)
        ->and($data['outcomes'][0]['indikator'])->toBe('Indeks Minat Baca Siswa')
        ->and($data['outcomes'][0]['status'])->toBe('Terisi (Selesai)');
});

it('returns correct structure for capaian_output key', function () {
    $org = Organization::create(['nama_organization' => 'Unit KB/TK']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Super Admin', 'email' => 'admin@test.com']);
    $user->assignRole($role);
    $this->actingAs($user);

    $pk = ProgramKerja::create([
        'id_organization'     => $org->id,
        'id_tahun_pelajaran'  => $tp->id,
        'nama_program_kerja'  => 'Pentas Seni Anak',
        'kode_program_kerja'  => 'PK-04',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja'         => $pk->id,
        'nama_kegiatan'            => 'Pentas Seni Akhir Tahun',
        'tanggal_mulai_kegiatan'   => '2026-11-15',
        'tanggal_selesai_kegiatan' => '2026-11-15',
        'frekuensi'                => 0,
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai'                   => '2026-11-15',
        'tanggal_selesai'                 => '2026-11-15',
    ]);

    OutputKunciFrekuensiKegiatan::create([
        'id_tgl_frekuensi' => $freq->id,
        'output_kunci'     => '100% siswa tampil di panggung',
        'target'           => '100%',
        'aktual'           => '100%',
    ]);

    $data = MonitoringScorecardDetailHelper::getDetailData('capaian_output', ['organization_id' => (string) $org->id, 'tahun_pelajaran' => (string) $tp->id]);

    expect($data)->toBeArray()
        ->and($data['type'])->toBe('capaian_output')
        ->and($data['outputs'])->toHaveCount(1)
        ->and($data['outputs'][0]['output_kunci'])->toBe('100% siswa tampil di panggung')
        ->and($data['outputs'][0]['status'])->toBe('Terisi')
        ->and($data['outputs'][0]['url'])->toContain('pelaksanaan?relation=output_kunci');
});

it('returns correct structure for partisipasi_peserta key', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Super Admin', 'email' => 'admin@test.com']);
    $user->assignRole($role);
    $this->actingAs($user);

    $pk = ProgramKerja::create([
        'id_organization'     => $org->id,
        'id_tahun_pelajaran'  => $tp->id,
        'nama_program_kerja'  => 'Retret Siswa Kelas XII',
        'kode_program_kerja'  => 'PK-05',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja'         => $pk->id,
        'nama_kegiatan'            => 'Retret Gelombang 1',
        'tanggal_mulai_kegiatan'   => '2026-12-01',
        'tanggal_selesai_kegiatan' => '2026-12-03',
        'frekuensi'                => 0,
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai'                   => '2026-12-01',
        'tanggal_selesai'                 => '2026-12-03',
    ]);

    RincianPesertaEventFrekuensi::create([
        'id_tgl_frekuensi' => $freq->id,
        'nama_peserta'     => 'Budi Santoso',
        'kehadiran'        => true,
    ]);
    RincianPesertaEventFrekuensi::create([
        'id_tgl_frekuensi' => $freq->id,
        'nama_peserta'     => 'Siti Rahma',
        'kehadiran'        => true,
    ]);

    $data = MonitoringScorecardDetailHelper::getDetailData('partisipasi_peserta', ['organization_id' => (string) $org->id, 'tahun_pelajaran' => (string) $tp->id]);

    expect($data)->toBeArray()
        ->and($data['type'])->toBe('partisipasi_peserta')
        ->and($data['partisipasi'])->toHaveCount(1)
        ->and($data['partisipasi'][0]['terdaftar'])->toBe('2 Orang')
        ->and($data['partisipasi'][0]['hadir'])->toBe('2 Orang')
        ->and($data['partisipasi'][0]['kehadiran_pct'])->toBe('100,0%');
});

it('returns correct structure for sebaran_fase key', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMP']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Super Admin', 'email' => 'admin@test.com']);
    $user->assignRole($role);
    $this->actingAs($user);

    $pk = ProgramKerja::create([
        'id_organization'     => $org->id,
        'id_tahun_pelajaran'  => $tp->id,
        'nama_program_kerja'  => 'LDKS Pengurus OSIS',
        'kode_program_kerja'  => 'PK-06',
        'status_approval'     => 1, // Draft -> Desain
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja'         => $pk->id,
        'nama_kegiatan'            => 'LDKS Angkatan 2026',
        'tanggal_mulai_kegiatan'   => '2026-08-10',
        'tanggal_selesai_kegiatan' => '2026-08-11',
        'frekuensi'                => 0,
    ]);

    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai'                   => '2026-08-10',
        'tanggal_selesai'                 => '2026-08-11',
    ]);

    $data = MonitoringScorecardDetailHelper::getDetailData('sebaran_fase', ['organization_id' => (string) $org->id, 'tahun_pelajaran' => (string) $tp->id]);

    expect($data)->toBeArray()
        ->and($data['type'])->toBe('sebaran_fase')
        ->and($data['phase_breakdown'])->toHaveCount(5)
        ->and($data['events'])->toHaveCount(1)
        ->and($data['events'][0]['fase'])->toBe('Desain');
});

it('returns correct structure for keterlibatan_panitia key', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Super Admin', 'email' => 'admin@test.com']);
    $user->assignRole($role);
    $this->actingAs($user);

    $emp = Employee::create([
        'nama'            => 'Drs. Handoko',
        'id_organization' => $org->id,
    ]);

    $peran = PeranPanitia::create([
        'peran_panitia' => 'Ketua Pelaksana',
    ]);

    $pk = ProgramKerja::create([
        'id_organization'     => $org->id,
        'id_tahun_pelajaran'  => $tp->id,
        'nama_program_kerja'  => 'HUT Sekolah ke-40',
        'kode_program_kerja'  => 'PK-07',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja'         => $pk->id,
        'nama_kegiatan'            => 'Puncak Perayaan HUT',
        'tanggal_mulai_kegiatan'   => '2026-11-20',
        'tanggal_selesai_kegiatan' => '2026-11-20',
        'frekuensi'                => 0,
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai'                   => '2026-11-20',
        'tanggal_selesai'                 => '2026-11-20',
    ]);

    $panitia = PanitiaEventFrekuensi::create([
        'id_tgl_frekuensi' => $freq->id,
        'id_peran_panitia' => $peran->id,
    ]);

    AktorPanitiaFrekuensi::create([
        'id_panitia_frekuensi_event' => $panitia->id,
        'id_employee'                => $emp->id,
    ]);

    $data = MonitoringScorecardDetailHelper::getDetailData('keterlibatan_panitia', ['organization_id' => (string) $org->id, 'tahun_pelajaran' => (string) $tp->id]);

    expect($data)->toBeArray()
        ->and($data['type'])->toBe('keterlibatan_panitia')
        ->and($data['top_employees'])->toHaveCount(1)
        ->and($data['top_employees'][0]['nama'])->toBe('Drs. Handoko')
        ->and($data['top_employees'][0]['total_event'])->toBe(1)
        ->and($data['kpis'])->toHaveCount(5)
        ->and($data['panitia_list'])->toHaveCount(1)
        ->and($data['panitia_list'][0]['is_own'])->toBeFalse()
        ->and($data['panitia_list'][0]['involvement_label'])->toBe('Event Rekan');
});

it('handles unknown key gracefully with fallback structure', function () {
    $data = MonitoringScorecardDetailHelper::getDetailData('unknown_metric_key');

    expect($data)->toBeArray()
        ->and($data['type'])->toBe('unknown')
        ->and($data['title'])->toBe('Informasi Metrik Monitoring')
        ->and($data['kpis'])->toBeArray();
});
