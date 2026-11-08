<?php

use App\Enums\StatusApproval;
use App\Models\KategoriOutcome;
use App\Models\Organization;
use App\Models\Outcome;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    if (! Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('permissions')) {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (! Schema::hasTable('model_has_permissions')) {
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (! Schema::hasTable('users')) {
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

    if (! Schema::hasTable('organization')) {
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

    if (! Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('organization_id')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('kategori_outcomes')) {
        Schema::create('kategori_outcomes', function (Blueprint $table) {
            $table->id();
            $table->string('kategori_outcome');
            $table->unsignedBigInteger('id_statis')->nullable();
            $table->string('id_pj_categories')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->unsignedBigInteger('id_kategori_outcome')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->text('latar_belakang_kebutuhan_isu')->nullable();
            $table->date('tanggal_mulai_rentang_program')->nullable();
            $table->date('tanggal_selesai_rentang_program')->nullable();
            $table->integer('status_approval')->default(1);
            $table->integer('status_input_project')->default(1);
            $table->boolean('is_investasi')->default(false);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('kode_outcome')->nullable();
            $table->string('outcome')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->string('nip')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('aktor')) {
        Schema::create('aktor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->timestamps();
        });
    }

    Role::findOrCreate('SUPER_ADMIN');
    Role::findOrCreate('KEPALA_UNIT');
});

it('renders cetak-rekap-latar-belakang without outcome columns when show_outcome is 0 or omitted', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'Unit SD']);

    $kat = KategoriOutcome::create(['kategori_outcome' => 'Akademik Inti']);
    $pk = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Tanpa Kolom Outcome',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'id_kategori_outcome' => $kat->id,
        'latar_belakang_kebutuhan_isu' => 'Isu Penting',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    Outcome::create([
        'id_program_kerja' => $pk->id,
        'outcome' => 'Hasil Belajar Meningkat',
    ]);

    $user = User::create(['name' => 'Admin User', 'email' => 'admin_test@test.com']);
    $user->assignRole('SUPER_ADMIN');

    $response = $this->actingAs($user)->get(route('program-kerja.cetak-rekap-latar-belakang', [
        'organization' => $org->id,
        'tahun_ajaran' => $tp->id,
        'show_outcome' => 0,
    ]));

    $response->assertOk();
    $response->assertSee('Proker Tanpa Kolom Outcome');
    // Header for Kategori Outcome / Outcome should not be rendered
    $response->assertDontSee('<th style="width: 140px;">Kategori Outcome</th>', false);
});

it('renders cetak-rekap-latar-belakang with outcome columns and multiple outcomes numbered when show_outcome is 1', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'Unit SMP']);

    $kat = KategoriOutcome::create(['kategori_outcome' => 'Minat & Bakat']);
    $pk = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Ekstrakurikuler Robotik',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'id_kategori_outcome' => $kat->id,
        'latar_belakang_kebutuhan_isu' => 'Siswa berbakat perlu wadah',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    Outcome::create([
        'id_program_kerja' => $pk->id,
        'outcome' => 'Siswa menguasai logika coding',
    ]);
    Outcome::create([
        'id_program_kerja' => $pk->id,
        'outcome' => 'Juara kompetisi robotik nasional',
    ]);

    $user = User::create(['name' => 'Admin User 2', 'email' => 'admin_test2@test.com']);
    $user->assignRole('SUPER_ADMIN');

    $response = $this->actingAs($user)->get(route('program-kerja.cetak-rekap-latar-belakang', [
        'organization' => $org->id,
        'tahun_ajaran' => $tp->id,
        'show_outcome' => 1,
    ]));

    $response->assertOk();
    $response->assertSee('Minat & Bakat');
    $response->assertSee('1. Siswa menguasai logika coding');
    $response->assertSee('2. Juara kompetisi robotik nasional');
});

it('filters program kerja by kategori_outcome correctly', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'Unit SMA']);

    $kat1 = KategoriOutcome::create(['kategori_outcome' => 'Akademik Inti']);
    $kat2 = KategoriOutcome::create(['kategori_outcome' => 'Support']);

    $pk1 = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Akademik',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'id_kategori_outcome' => $kat1->id,
        'latar_belakang_kebutuhan_isu' => 'Isu Akademik',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $pk2 = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Support Sarpras',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'id_kategori_outcome' => $kat2->id,
        'latar_belakang_kebutuhan_isu' => 'Isu Sarpras',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $user = User::create(['name' => 'Admin User 3', 'email' => 'admin_test3@test.com']);
    $user->assignRole('SUPER_ADMIN');

    // Filter by kat1
    $resKat1 = $this->actingAs($user)->get(route('program-kerja.cetak-rekap-latar-belakang', [
        'organization' => $org->id,
        'tahun_ajaran' => $tp->id,
        'kategori_outcome' => $kat1->id,
    ]));
    $resKat1->assertOk();
    $programs = $resKat1->viewData('programKerjas');
    expect($programs->pluck('id')->toArray())->toContain($pk1->id);
    expect($programs->pluck('id')->toArray())->not->toContain($pk2->id);

    // Invalid kategori_outcome returns 404
    $resInvalid = $this->actingAs($user)->get(route('program-kerja.cetak-rekap-latar-belakang', [
        'organization' => $org->id,
        'tahun_ajaran' => $tp->id,
        'kategori_outcome' => 999999,
    ]));
    $resInvalid->assertNotFound();
});

it('supports cetak pdf and excel with show_outcome and kategori_outcome filter', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'Unit TK']);

    $kat = KategoriOutcome::create(['kategori_outcome' => 'Karakter & Spiritual']);
    $pk = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Karakter TK',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'id_kategori_outcome' => $kat->id,
        'latar_belakang_kebutuhan_isu' => 'Penanaman nilai karakter sejak dini',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    Outcome::create([
        'id_program_kerja' => $pk->id,
        'outcome' => 'Anak mandiri dan berbudi pekerti luhur',
    ]);

    $user = User::create(['name' => 'Admin User 4', 'email' => 'admin_test4@test.com']);
    $user->assignRole('SUPER_ADMIN');

    $params = [
        'organization' => $org->id,
        'tahun_ajaran' => $tp->id,
        'kategori_outcome' => $kat->id,
        'show_outcome' => 1,
    ];

    // PDF export
    $resPdf = $this->actingAs($user)->get(route('program-kerja.cetak-rekap-latar-belakang', array_merge($params, ['cetak' => 'pdf'])));
    $resPdf->assertOk();
    $resPdf->assertHeader('content-type', 'application/pdf');

    // Excel export
    $resExcel = $this->actingAs($user)->get(route('program-kerja.cetak-rekap-latar-belakang', array_merge($params, ['cetak' => 'excel'])));
    $resExcel->assertOk();
});
