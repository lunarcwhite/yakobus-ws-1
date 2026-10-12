<?php

use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TahunPelajaran;
use App\Models\SumberDana;
use App\Models\User;
use App\Models\Employee;
use App\Enums\StatusApproval;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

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
            $table->double('anggaran_event_peserta_didik')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_tampilkan')->default(true);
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

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('honor')) {
        Schema::create('honor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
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

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->timestamp('email_verified_at')->nullable();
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

    if (!Schema::hasTable('sumber_danas')) {
        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->string('nama_sumber_dana')->nullable();
            $table->string('slug')->nullable();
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
            $table->boolean('is_investasi')->default(false);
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

    if (!Schema::hasTable('kategori_item_anggaran')) {
        Schema::create('kategori_item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori_item_anggaran')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('item_anggaran')) {
        Schema::create('item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kategori_item_anggaran_id')->nullable();
            $table->string('nama_item_anggaran')->nullable();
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
            $table->integer('frekuensi')->default(0);
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('update_anggaran_program_kerja')) {
        Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->decimal('total_budget_line', 15, 2)->default(0);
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

    if (!Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('jenis_pencairan_anggaran')->default('Transfer Langsung');
            $table->integer('status_approval')->default(0);
            $table->double('total_amount')->default(0);
            $table->double('total_pencairan')->default(0);
            $table->double('nominal')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_item_pencairan_anggarans')) {
        Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->double('jumlah_pengajuan')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_anggaran_diambil')) {
        Schema::create('pengajuan_anggaran_diambil', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_anggaran_yang_diambil')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_pencairan_anggaran')) {
        Schema::create('pengajuan_pencairan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('jenis_pencairan_anggaran')->default('Transfer Langsung');
            $table->integer('status_approval')->default(0);
            $table->double('total_amount')->default(0);
            $table->double('total_pencairan')->default(0);
            $table->double('nominal')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('realisasi_anggarans')) {
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->double('total')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sasaran_peserta')->nullable();
            $table->integer('jumlah_peserta')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_honors')) {
        Schema::create('pengajuan_honors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('source')->nullable();
            $table->string('unit')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('honorable_id')->nullable();
            $table->string('honorable_type')->nullable();
            $table->integer('bulan')->nullable();
            $table->integer('tahun')->nullable();
            $table->double('fee', 15, 2)->default(0);
            $table->double('total_amount')->default(0);
            $table->integer('status_approval')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('approval_lpj')) {
        Schema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->integer('status_approved')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('cash_ins')) {
        Schema::create('cash_ins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_yang_dikembalikan')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('defisits')) {
        Schema::create('defisits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_defisit')->default(0);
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

    if (!Schema::hasTable('perans')) {
        Schema::create('perans', function (Blueprint $table) {
            $table->id();
            $table->string('peran')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('darci')) {
        Schema::create('darci', function (Blueprint $table) {
            $table->id();
            $table->string('darci')->nullable();
            $table->string('nama_darci')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor')) {
        Schema::create('aktor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_peran')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_kategori_aktor')->nullable();
            $table->unsignedBigInteger('id_darci')->nullable();
            $table->timestamps();
        });
    }

    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);

    SumberDana::firstOrCreate(['slug' => 'spp'], ['nama' => 'SPP', 'nama_sumber_dana' => 'SPP']);
    SumberDana::firstOrCreate(['slug' => 'bos'], ['nama' => 'BOS', 'nama_sumber_dana' => 'BOS']);
});

test('it redirects unauthenticated user to login for cetak-rekap', function () {
    $response = $this->get(route('program-kerja.cetak-rekap'));
    $response->assertRedirect('/login');
});

test('it renders cetak-rekap HTML preview with reconciliation stats for super admin', function () {
    $tp = TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $org = Organization::create([
        'nama_organization' => 'Unit SMA',
        'nama_organization_full' => 'SMA Katolik Santo Yakobus',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    $prog = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Class Meeting SMA',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prog->id,
        'nama_kegiatan' => 'Kegiatan Utama',
        'tanggal_mulai_kegiatan' => '2026-10-01',
        'tanggal_selesai_kegiatan' => '2026-10-02',
        'frekuensi' => 0,
    ]);

    $user = User::create([
        'name' => 'Super Admin User',
        'email' => 'superadmin@example.com',
    ]);
    $user->assignRole('SUPER_ADMIN');

    $response = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', [
        'organization' => $org->id,
        'tahun_ajaran' => $tp->id,
        'budget_phase' => 'planning',
    ]));

    $response->assertStatus(200);
    $response->assertViewHas('subTotalSemuaProject');
    $response->assertViewHas('danaKeluarBersih');
    $response->assertViewHas('totalCashIn');
    $response->assertViewHas('totalDefisit');
    $response->assertViewHas('unitHonors');
});

test('it generates PDF export for preparation and reporting budget phases', function () {
    $tp = TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $org = Organization::create([
        'nama_organization' => 'Unit SMP',
        'nama_organization_full' => 'SMP Katolik Santo Yakobus',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    $prog = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'LDKS SMP',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $user = User::create([
        'name' => 'Super Admin User 2',
        'email' => 'superadmin2@example.com',
    ]);
    $user->assignRole('SUPER_ADMIN');

    // Preparation phase PDF
    $responsePrep = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', [
        'cetak' => 'pdf',
        'budget_phase' => 'preparation',
        'organization' => $org->id,
        'tahun_ajaran' => $tp->id,
    ]));

    $responsePrep->assertStatus(200);
    $responsePrep->assertHeader('content-type', 'application/pdf');

    // Reporting / Realisasi phase PDF
    $responseRep = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', [
        'cetak' => 'pdf',
        'budget_phase' => 'reporting',
        'organization' => $org->id,
        'tahun_ajaran' => $tp->id,
    ]));

    $responseRep->assertStatus(200);
    $responseRep->assertHeader('content-type', 'application/pdf');
});

test('it generates Excel export successfully', function () {
    $tp = TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $org = Organization::create([
        'nama_organization' => 'Unit SD',
        'nama_organization_full' => 'SD Katolik Santo Yakobus',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    $prog = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Field Trip SD',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $user = User::create([
        'name' => 'Super Admin User 3',
        'email' => 'superadmin3@example.com',
    ]);
    $user->assignRole('SUPER_ADMIN');

    $response = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', [
        'cetak' => 'excel',
        'organization' => $org->id,
        'tahun_ajaran' => $tp->id,
    ]));

    $response->assertStatus(200);
});

test('it restricts kepala unit to only view their own organization programs', function () {
    $tp = TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $org1 = Organization::create([
        'nama_organization' => 'Unit TK',
        'nama_organization_full' => 'TK Katolik Santo Yakobus',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    $org2 = Organization::create([
        'nama_organization' => 'Unit SMA',
        'nama_organization_full' => 'SMA Katolik Santo Yakobus',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    $prog1 = ProgramKerja::create([
        'id_organization' => $org1->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Pentas Seni TK',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $prog2 = ProgramKerja::create([
        'id_organization' => $org2->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Retret SMA',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $user = User::create([
        'name' => 'Kepala Unit TK',
        'email' => 'ku_tk@example.com',
    ]);
    $user->assignRole('KEPALA_UNIT');
    $user->organizations()->attach($org1->id);

    // Ku TK attempts to view Org 2 (SMA)
    $response = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', [
        'organization' => $org2->id,
        'tahun_ajaran' => $tp->id,
    ]));

    $response->assertStatus(200);
    $programsInView = $response->viewData('programKerjas');
    expect($programsInView->pluck('id')->toArray())->toContain($prog1->id);
    expect($programsInView->pluck('id')->toArray())->not->toContain($prog2->id);
});

