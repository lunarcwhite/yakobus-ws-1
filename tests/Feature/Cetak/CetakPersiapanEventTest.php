<?php

use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TahunPelajaran;
use App\Models\KategoriAktor;
use App\Models\RincianPesertaEventFrekuensi;
use App\Models\PeranPanitia;
use App\Models\PanitiaEventFrekuensiPersiapan;
use App\Models\AktorPanitiaFrekuensiPersiapan;
use App\Models\DaftarSDMEventFrekuensiPersiapan;
use App\Models\AktorSdmEventFrekuensiPersiapan;
use App\Models\User;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Model::unguard();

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

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->string('nama_organization_full')->nullable();
            $table->string('kategori')->nullable();
            $table->decimal('anggaran_organization', 15, 2)->default(0);
            $table->decimal('anggaran_awal', 15, 2)->nullable();
            $table->integer('jumlah_siswa')->nullable();
            $table->decimal('anggaran_per_siswa', 15, 2)->nullable();
            $table->decimal('anggaran_event_peserta_didik', 15, 2)->nullable();
            $table->boolean('is_active')->default(true);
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

    if (!Schema::hasTable('kepala_unit')) {
        Schema::create('kepala_unit', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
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

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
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

    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);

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
            $table->string('nip')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization');
            $table->unsignedBigInteger('id_tahun_pelajaran');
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
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('indikator_outcome')) {
        Schema::create('indikator_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('output_outcome')) {
        Schema::create('output_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->integer('frekuensi')->default(0);
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sasaran_peserta')->nullable();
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

    if (!Schema::hasTable('satuan_peserta')) {
        Schema::create('satuan_peserta', function (Blueprint $table) {
            $table->id();
            $table->string('nama_satuan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
            $table->string('nama_event')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('bukti_kehadiran')->nullable();
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kategori_aktors')) {
        Schema::create('kategori_aktors', function (Blueprint $table) {
            $table->id();
            $table->string('kategori')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_peserta_event_frekuensis')) {
        Schema::create('rincian_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_kategori_aktor')->nullable();
            $table->string('jenjang')->nullable();
            $table->string('nama_peserta')->nullable();
            $table->string('unit')->nullable();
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

    if (!Schema::hasTable('panitia_event_frekuensi_persiapans')) {
        Schema::create('panitia_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_original')->nullable();
            $table->unsignedBigInteger('id_peran_panitia')->nullable();
            $table->text('tugas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor_panitia_frekuensi_persiapans')) {
        Schema::create('aktor_panitia_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_panitia_frekuensi_persiapan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('sumber')->nullable();
            $table->boolean('kehadiran')->default(false);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('daftar_sdm_event_frekuensi_persiapans')) {
        Schema::create('daftar_sdm_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_original')->nullable();
            $table->string('peran')->nullable();
            $table->text('tugas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor_sdm_event_frekuensi_persiapans')) {
        Schema::create('aktor_sdm_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_daftar_sdm_frekuensi_persiapan')->nullable();
            $table->string('nama')->nullable();
            $table->string('sumber')->nullable();
            $table->boolean('kehadiran')->default(false);
            $table->timestamps();
        });
    }
});

test('authorized unit user can print daftar peserta in a4 portrait pdf', function () {
    $org = Organization::create(['nama_organization' => 'SMP']);
    $tahun = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);

    $user = User::create([
        'name' => 'Kepala Unit SMP',
        'email' => 'ku_smp_cetak@test.com',
        'password' => bcrypt('secret'),
    ]);
    $user->assignRole('KEPALA_UNIT');
    $user->organizations()->attach($org->id);

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tahun->id,
        'nama_program_kerja' => 'Proker SMP',
    ]);

    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'LDKS SMP',
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'nama_event' => 'LDKS SMP Gelombang 1',
        'tanggal_mulai' => '2026-09-01',
        'tanggal_selesai' => '2026-09-02',
    ]);

    $kategori = KategoriAktor::create(['kategori' => 'Peserta Didik']);
    RincianPesertaEventFrekuensi::create([
        'id_tgl_frekuensi' => $freq->id,
        'id_kategori_aktor' => $kategori->id,
        'jenjang' => 'SMP',
        'nama_peserta' => 'Budi Santoso',
        'unit' => '7A',
    ]);

    // 1. Default (none)
    $responseDefault = $this->actingAs($user)->get(route('cetak.peserta', $freq->id));
    expect($responseDefault->status())->toBe(200)
        ->and($responseDefault->headers->get('content-type'))->toBe('application/pdf');

    // 2. Checklist option
    $responseChecklist = $this->actingAs($user)->get(route('cetak.peserta', ['id' => $freq->id, 'format_kehadiran' => 'checklist']));
    expect($responseChecklist->status())->toBe(200)
        ->and($responseChecklist->headers->get('content-type'))->toBe('application/pdf');

    // 3. TTD option
    $responseTtd = $this->actingAs($user)->get(route('cetak.peserta', ['id' => $freq->id, 'format_kehadiran' => 'ttd']));
    expect($responseTtd->status())->toBe(200)
        ->and($responseTtd->headers->get('content-type'))->toBe('application/pdf');
});

test('authorized unit user can print susunan panitia in a4 portrait pdf with all attendance options', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    $tahun = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);

    $user = User::create([
        'name' => 'Kepala Unit SMA',
        'email' => 'ku_sma_cetak@test.com',
        'password' => bcrypt('secret'),
    ]);
    $user->assignRole('KEPALA_UNIT');
    $user->organizations()->attach($org->id);

    $emp = Employee::create([
        'nama' => 'Pak Guru Panitia',
        'id_organization' => $org->id,
    ]);

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tahun->id,
        'nama_program_kerja' => 'Proker SMA',
    ]);

    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Retreat SMA',
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'nama_event' => 'Retreat SMA 2026',
        'tanggal_mulai' => '2026-10-01',
        'tanggal_selesai' => '2026-10-03',
    ]);

    $peran = PeranPanitia::create(['peran_panitia' => 'Ketua Panitia']);
    $panitia = PanitiaEventFrekuensiPersiapan::create([
        'id_tgl_frekuensi' => $freq->id,
        'id_peran_panitia' => $peran->id,
        'tugas' => 'Memimpin jalannya acara',
    ]);

    AktorPanitiaFrekuensiPersiapan::create([
        'id_panitia_frekuensi_persiapan' => $panitia->id,
        'id_employee' => $emp->id,
    ]);

    // 1. Default (none)
    $responseDefault = $this->actingAs($user)->get(route('cetak.panitia', $freq->id));
    expect($responseDefault->status())->toBe(200)
        ->and($responseDefault->headers->get('content-type'))->toBe('application/pdf');

    // 2. Checklist option
    $responseChecklist = $this->actingAs($user)->get(route('cetak.panitia', ['id' => $freq->id, 'format_kehadiran' => 'checklist']));
    expect($responseChecklist->status())->toBe(200)
        ->and($responseChecklist->headers->get('content-type'))->toBe('application/pdf');

    // 3. TTD option
    $responseTtd = $this->actingAs($user)->get(route('cetak.panitia', ['id' => $freq->id, 'format_kehadiran' => 'ttd']));
    expect($responseTtd->status())->toBe(200)
        ->and($responseTtd->headers->get('content-type'))->toBe('application/pdf');
});

test('authorized unit user can print daftar sdm non panitia in a4 portrait pdf with all attendance options', function () {
    $org = Organization::create(['nama_organization' => 'SD']);
    $tahun = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);

    $user = User::create([
        'name' => 'Kepala Unit SD',
        'email' => 'ku_sd_cetak@test.com',
        'password' => bcrypt('secret'),
    ]);
    $user->assignRole('KEPALA_UNIT');
    $user->organizations()->attach($org->id);

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tahun->id,
        'nama_program_kerja' => 'Proker SD',
    ]);

    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Pentas Seni SD',
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'nama_event' => 'Pentas Seni SD 2026',
        'tanggal_mulai' => '2026-11-15',
        'tanggal_selesai' => '2026-11-15',
    ]);

    $sdm = DaftarSDMEventFrekuensiPersiapan::create([
        'id_tgl_frekuensi' => $freq->id,
        'peran' => 'Sound Engineer',
        'tugas' => 'Mengatur tata suara panggung',
    ]);

    AktorSdmEventFrekuensiPersiapan::create([
        'id_daftar_sdm_frekuensi_persiapan' => $sdm->id,
        'nama' => 'Joko Sound',
    ]);

    // 1. Default (none)
    $responseDefault = $this->actingAs($user)->get(route('cetak.sdm', $freq->id));
    expect($responseDefault->status())->toBe(200)
        ->and($responseDefault->headers->get('content-type'))->toBe('application/pdf');

    // 2. Checklist option
    $responseChecklist = $this->actingAs($user)->get(route('cetak.sdm', ['id' => $freq->id, 'format_kehadiran' => 'checklist']));
    expect($responseChecklist->status())->toBe(200)
        ->and($responseChecklist->headers->get('content-type'))->toBe('application/pdf');

    // 3. TTD option
    $responseTtd = $this->actingAs($user)->get(route('cetak.sdm', ['id' => $freq->id, 'format_kehadiran' => 'ttd']));
    expect($responseTtd->status())->toBe(200)
        ->and($responseTtd->headers->get('content-type'))->toBe('application/pdf');
});
