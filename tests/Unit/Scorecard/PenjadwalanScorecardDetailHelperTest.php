<?php

namespace Tests\Unit\Scorecard;

use App\Enums\StatusApproval;
use App\Models\ExcludeFromCalculateJp;
use App\Models\Jenjang;
use App\Models\KategoriOutcome;
use App\Models\Kelas;
use App\Models\Organization;
use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanEfektifKelas;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Models\PenjadwalanKategori;
use App\Models\PenjadwalanKelas;
use App\Models\ProgramKerja;
use App\Models\SasaranPesertaProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Scorecard\PenjadwalanScorecardDetailHelper;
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

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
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
            $table->index(['model_id', 'model_type']);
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
        });
    }

    if (!Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('organization_id')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->double('anggaran_event_peserta_didik')->default(0);
            $table->boolean('is_pendidikan')->default(true);
            $table->boolean('is_tampilkan')->default(true);
            $table->boolean('is_tampilkan_di_dashboard')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('organizations')) {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->double('anggaran_event_peserta_didik')->default(0);
            $table->boolean('is_pendidikan')->default(true);
            $table->boolean('is_tampilkan')->default(true);
            $table->boolean('is_tampilkan_di_dashboard')->default(true);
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

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('jenjang')) {
        Schema::create('jenjang', function (Blueprint $table) {
            $table->id();
            $table->string('jenjang')->nullable();
            $table->string('nama_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('jenjangs')) {
        Schema::create('jenjangs', function (Blueprint $table) {
            $table->id();
            $table->string('jenjang')->nullable();
            $table->string('nama_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->string('nama_kelas')->nullable();
            $table->integer('durasi_per_jp')->default(40);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('penjadwalan_efektif')) {
        Schema::create('penjadwalan_efektif', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->unsignedBigInteger('id_unit')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('penjadwalan_efektif_kelas')) {
        Schema::create('penjadwalan_efektif_kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_penjadwalan_efektif')->nullable();
            $table->unsignedBigInteger('id_penjadwalan_kelas')->nullable();
            $table->integer('status')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('penjadwalan_kelas')) {
        Schema::create('penjadwalan_kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('jam_pelajaran_efektif_kelas')) {
        Schema::create('jam_pelajaran_efektif_kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_penjadwalan_efektif_kelas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pj_holidays')) {
        Schema::create('pj_holidays', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pj_foundation_days')) {
        Schema::create('pj_foundation_days', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pj_categories')) {
        Schema::create('pj_categories', function (Blueprint $table) {
            $table->string('id', 50)->primary();
            $table->string('name', 100)->nullable();
            $table->string('color')->nullable();
            $table->integer('priority')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kategori_outcomes')) {
        Schema::create('kategori_outcomes', function (Blueprint $table) {
            $table->id();
            $table->string('id_pj_categories')->nullable();
            $table->string('kategori_outcome')->nullable();
            $table->string('nama_kategori_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->unsignedBigInteger('id_kategori_outcome')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->integer('status_input_project')->default(1);
            $table->integer('status_approval')->default(StatusApproval::DIAPPROVE_PLH->value);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('outcome')->nullable();
            $table->string('kode_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('indikator_outcomes')) {
        Schema::create('indikator_outcomes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->string('indikator_outcome')->nullable();
            $table->string('aktual')->nullable();
            $table->string('attachment')->nullable();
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
            $table->boolean('pelaksanaan_termasuk_hari_weekend')->default(false);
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

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->integer('is_active')->default(1);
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

    if (!Schema::hasTable('exclude_project_from_calculate_jps')) {
        Schema::create('exclude_project_from_calculate_jps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->decimal('custom_jp', 8, 2)->default(1);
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
});

test('it returns correct structure and data for hari_efektif key', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'SMP Yakobus']);
    $jenjang = Jenjang::create(['jenjang' => 'SMP', 'nama_jenjang' => 'SMP']);

    $user = User::create(['name' => 'Admin Penjadwalan', 'email' => 'admin@yakobus.sch.id']);
    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user->assignRole($role);
    $this->actingAs($user);

    $kelas = Kelas::create([
        'id_organization' => $org->id,
        'id_jenjang'      => $jenjang->id,
        'nama_kelas'      => 'Kelas 7A',
        'durasi_per_jp'   => 40,
    ]);

    $pEfektif = PenjadwalanEfektif::create([
        'id_kelas'       => $kelas->id,
        'id_unit'        => $org->id,
        'tanggal_mulai'  => '2026-07-15',
        'tanggal_selesai'=> '2026-07-15',
    ]);

    $pKelas = PenjadwalanKelas::create(['id_kelas' => $kelas->id]);
    PenjadwalanEfektifKelas::create([
        'id_penjadwalan_efektif' => $pEfektif->id,
        'id_penjadwalan_kelas'   => $pKelas->id,
        'status'                 => 1,
    ]);

    PenjadwalanHariLibur::create([
        'name'       => 'Hari Kemerdekaan',
        'start_date' => '2026-08-17',
        'end_date'   => '2026-08-17',
    ]);

    PenjadwalanHariPondasi::create([
        'name'       => 'Pesta Yayasan',
        'start_date' => '2026-10-05',
        'end_date'   => '2026-10-05',
    ]);

    $data = PenjadwalanScorecardDetailHelper::getDetailData('hari_efektif', ['organization_id' => (string) $org->id]);

    expect($data)->toBeArray()
        ->and($data['type'])->toBe('hari_efektif')
        ->and($data['kpis'])->toBeArray()->toHaveCount(4)
        ->and($data['class_breakdown'])->toBeArray()->toHaveCount(1)
        ->and($data['class_breakdown'][0]['nama_kelas'])->toBe('Kelas 7A')
        ->and($data['holidays'])->toBeArray()->toHaveCount(2);
});

test('it returns correct structure for jp_supply key', function () {
    $org = Organization::create(['nama_organization' => 'SMA Yakobus']);
    $jenjang = Jenjang::create(['jenjang' => 'SMA', 'nama_jenjang' => 'SMA']);

    $user = User::create(['name' => 'Admin User', 'email' => 'admin2@yakobus.sch.id']);
    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user->assignRole($role);
    $this->actingAs($user);

    $kelas = Kelas::create([
        'id_organization' => $org->id,
        'id_jenjang'      => $jenjang->id,
        'nama_kelas'      => 'Kelas 10 MIPA 1',
        'durasi_per_jp'   => 45,
    ]);

    $data = PenjadwalanScorecardDetailHelper::getDetailData('jp_supply', ['organization_id' => (string) $org->id]);

    expect($data)->toBeArray()
        ->and($data['type'])->toBe('jp_supply')
        ->and($data['kpis'])->toBeArray()->toHaveCount(3)
        ->and($data['class_breakdown'])->toBeArray()->toHaveCount(1)
        ->and($data['class_breakdown'][0]['durasi_per_jp'])->toBe('45 Menit');
});

test('it returns correct structure for jp_kbm key', function () {
    $org = Organization::create(['nama_organization' => 'SD Yakobus']);
    $jenjang = Jenjang::create(['jenjang' => 'SD', 'nama_jenjang' => 'SD']);

    $user = User::create(['name' => 'Super User', 'email' => 'super@yakobus.sch.id']);
    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user->assignRole($role);
    $this->actingAs($user);

    $kelas = Kelas::create([
        'id_organization' => $org->id,
        'id_jenjang'      => $jenjang->id,
        'nama_kelas'      => 'Kelas 1A',
        'durasi_per_jp'   => 35,
    ]);

    $data = PenjadwalanScorecardDetailHelper::getDetailData('jp_kbm', ['organization_id' => (string) $org->id]);

    expect($data)->toBeArray()
        ->and($data['type'])->toBe('jp_kbm')
        ->and($data['kpis'])->toBeArray()->toHaveCount(3)
        ->and($data['class_breakdown'])->toBeArray()->toHaveCount(1)
        ->and($data['class_breakdown'][0]['nama_kelas'])->toBe('Kelas 1A');
});

test('it returns correct structure for jp_demand key', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'SMP Yakobus']);
    $jenjang = Jenjang::create(['jenjang' => 'SMP', 'nama_jenjang' => 'SMP']);

    $user = User::create(['name' => 'Admin Demand', 'email' => 'demand@yakobus.sch.id']);
    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user->assignRole($role);
    $this->actingAs($user);

    $kelas = Kelas::create([
        'id_organization' => $org->id,
        'id_jenjang'      => $jenjang->id,
        'nama_kelas'      => 'Kelas 8A',
        'durasi_per_jp'   => 40,
    ]);

    $pjCat = PenjadwalanKategori::create(['id' => 'p2-cat', 'priority' => 2, 'name' => 'Pendukung']);
    $kategoriOutcome = KategoriOutcome::create([
        'id_pj_categories'      => $pjCat->id,
        'kategori_outcome'      => 'Asesmen & Retret',
        'nama_kategori_outcome' => 'Asesmen & Retret',
    ]);

    $proker = ProgramKerja::create([
        'id_organization'     => $org->id,
        'id_tahun_pelajaran'  => $tp->id,
        'id_kategori_outcome' => $kategoriOutcome->id,
        'nama_program_kerja'  => 'Retret Siswa',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja'        => $proker->id,
        'nama_kegiatan'           => 'Retret Kelas 8',
        'tanggal_mulai_kegiatan'  => '2026-10-10',
        'tanggal_selesai_kegiatan'=> '2026-10-10',
        'jam_mulai'               => '08:00:00',
        'jam_selesai'             => '12:00:00',
    ]);

    SasaranPesertaProgramKerja::create([
        'id_tgl_event' => $event->id,
        'id_jenjang'   => $jenjang->id,
    ]);

    $data = PenjadwalanScorecardDetailHelper::getDetailData('jp_demand', ['organization_id' => (string) $org->id, 'tahun_pelajaran' => (string) $tp->id]);

    expect($data)->toBeArray()
        ->and($data['type'])->toBe('jp_demand')
        ->and($data['kpis'])->toBeArray()->toHaveCount(3)
        ->and($data['class_breakdown'])->toBeArray()->toHaveCount(1)
        ->and($data['top_events'])->toBeArray()->toHaveCount(1)
        ->and($data['top_events'][0]['nama_kegiatan'])->toBe('Retret Kelas 8');
});

test('it returns correct structure for jp_balance key with formula', function () {
    $org = Organization::create(['nama_organization' => 'Unit Balance']);
    $jenjang = Jenjang::create(['jenjang' => 'SMA', 'nama_jenjang' => 'SMA']);

    $user = User::create(['name' => 'Admin Balance', 'email' => 'balance@yakobus.sch.id']);
    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user->assignRole($role);
    $this->actingAs($user);

    Kelas::create([
        'id_organization' => $org->id,
        'id_jenjang'      => $jenjang->id,
        'nama_kelas'      => 'Kelas 11 IPA',
        'durasi_per_jp'   => 45,
    ]);

    $data = PenjadwalanScorecardDetailHelper::getDetailData('jp_balance', ['organization_id' => (string) $org->id]);

    expect($data)->toBeArray()
        ->and($data['type'])->toBe('jp_balance')
        ->and($data['formula'])->toBeArray()
        ->and($data['formula'])->toHaveKeys(['supply', 'demand', 'balance', 'status', 'status_cls'])
        ->and($data['kpis'])->toBeArray()->toHaveCount(4)
        ->and($data['class_breakdown'])->toBeArray()->toHaveCount(1);
});

test('it returns correct structure for prioritas_events key', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'Unit Prioritas']);

    $user = User::create(['name' => 'Admin Pj', 'email' => 'pj@yakobus.sch.id']);
    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user->assignRole($role);
    $this->actingAs($user);

    $pj1 = PenjadwalanKategori::create(['id' => 'p1-cat', 'priority' => 1, 'name' => 'Inti']);
    $pj2 = PenjadwalanKategori::create(['id' => 'p2-cat', 'priority' => 2, 'name' => 'Pendukung']);

    $ko1 = KategoriOutcome::create(['id_pj_categories' => $pj1->id, 'kategori_outcome' => 'Kurikulum Inti', 'nama_kategori_outcome' => 'Kurikulum Inti']);
    $ko2 = KategoriOutcome::create(['id_pj_categories' => $pj2->id, 'kategori_outcome' => 'Kegiatan Pendukung', 'nama_kategori_outcome' => 'Kegiatan Pendukung']);

    ProgramKerja::create([
        'id_organization'     => $org->id,
        'id_tahun_pelajaran'  => $tp->id,
        'id_kategori_outcome' => $ko1->id,
        'nama_program_kerja'  => 'Proker P1',
    ]);

    ProgramKerja::create([
        'id_organization'     => $org->id,
        'id_tahun_pelajaran'  => $tp->id,
        'id_kategori_outcome' => $ko2->id,
        'nama_program_kerja'  => 'Proker P2',
    ]);

    $data = PenjadwalanScorecardDetailHelper::getDetailData('prioritas_events', ['organization_id' => (string) $org->id, 'tahun_pelajaran' => (string) $tp->id]);

    expect($data)->toBeArray()
        ->and($data['type'])->toBe('prioritas_events')
        ->and($data['kpis'])->toBeArray()->toHaveCount(4)
        ->and($data['priority_breakdown'])->toBeArray()->toHaveCount(2);
});

test('it returns correct structure for jadwal_bentrok key', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $orgA = Organization::create(['nama_organization' => 'Unit SMP']);
    $orgB = Organization::create(['nama_organization' => 'Unit SMA']);

    $user = User::create(['name' => 'Admin Konflik', 'email' => 'konflik@yakobus.sch.id']);
    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user->assignRole($role);
    $this->actingAs($user);

    $data = PenjadwalanScorecardDetailHelper::getDetailData('jadwal_bentrok', ['tahun_pelajaran' => (string) $tp->id]);

    expect($data)->toBeArray()
        ->and($data['type'])->toBe('jadwal_bentrok')
        ->and($data['kpis'])->toBeArray()->toHaveCount(3)
        ->and($data['conflict_pairs'])->toBeArray();
});

test('it handles unknown key gracefully with fallback structure', function () {
    $data = PenjadwalanScorecardDetailHelper::getDetailData('invalid_key_xyz');

    expect($data)->toBeArray()
        ->and($data['type'])->toBe('unknown')
        ->and($data['title'])->toBe('Informasi Metrik Penjadwalan')
        ->and($data['kpis'])->toBeArray()->toHaveCount(1);
});
