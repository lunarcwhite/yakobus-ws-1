<?php

use App\Enums\JenisPengembalian;
use App\Models\BuktiPengeluaran;
use App\Models\Defisit;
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
use Spatie\Permission\Models\Role;
use Tests\TestCase;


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

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employees')) {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tahun_pelajaran_id')->nullable();
            $table->string('nama_bidang')->nullable();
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
            $table->string('status')->nullable();
            $table->integer('status_approval')->default(0);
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
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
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






    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('jenis_pencairan_anggaran')->nullable();
            $table->double('total_pencairan')->default(0);
            $table->integer('status_approval')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('bukti_pengeluarans')) {

        Schema::create('bukti_pengeluarans', function (Blueprint $table) {
            $table->id();
            $table->string('no_bukti')->unique();
            $table->date('tanggal');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('defisits')) {
        Schema::create('defisits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_defisit')->nullable();
            $table->tinyInteger('jenis_pembayaran')->nullable();
            $table->date('tanggal_pembayaran')->nullable();
            $table->unsignedBigInteger('id_bukti_pengeluaran')->nullable();
            $table->string('sumber_defisit')->default('lpj');
            $table->string('no_lpj')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('transfer_defisits')) {
        Schema::create('transfer_defisits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_defisit')->unique();
            $table->string('nama_bank')->nullable();
            $table->string('atas_nama')->nullable();
            $table->string('rekening_tujuan')->nullable();
            $table->date('tanggal_transfer')->nullable();
            $table->string('bukti_transfer')->nullable();
            $table->timestamps();
        });
    }

    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
});

it('redirects unauthenticated users from cetak defisit and bukti pengeluaran routes', function () {
    $this->get('/cetak-defisit/1')->assertRedirect(route('login'));
    $this->get('/cetak-bukti-pengeluaran/1')->assertRedirect(route('login'));
});

it('prevents cross-organization IDOR for cetak defisit and cetak bukti pengeluaran', function () {
    $orgA = Organization::create(['nama_organization' => 'SD', 'nama_organization_full' => 'SD Santo Yakobus']);
    $orgB = Organization::create(['nama_organization' => 'SMP', 'nama_organization_full' => 'SMP Santo Yakobus']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);

    $userA = User::create([
        'name' => 'Kepala Unit SD',
        'email' => 'ku_sd_def@test.com',
        'password' => bcrypt('secret'),
    ]);
    $userA->assignRole('KEPALA_UNIT');
    $userA->organizations()->attach($orgA->id);

    // Create defisit for Unit B (SMP)
    $prokerB = ProgramKerja::create([
        'id_organization' => $orgB->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Proker SMP B',
    ]);
    $kegiatanB = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerB->id,
        'nama_kegiatan' => 'Kegiatan SMP B',
    ]);
    $frekuensiB = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanB->id,
        'nama_sub_kegiatan' => 'Sub SMP B',
    ]);

    $buktiB = BuktiPengeluaran::create([
        'no_bukti' => 'BKK/20260820/001',
        'tanggal' => '2026-08-20',
    ]);

    $defisitB = Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensiB->id,
        'id_bukti_pengeluaran' => $buktiB->id,
        'jumlah_defisit' => 300000,
        'jenis_pembayaran' => JenisPengembalian::CASH->value,
        'tanggal_pembayaran' => '2026-08-20',
        'sumber_defisit' => 'lpj',
    ]);

    // User A (Unit SD) tries to access Unit B's Cetak Defisit -> 403 Forbidden
    $response = $this->actingAs($userA)->get("/cetak-defisit/{$defisitB->id}");
    expect($response->status())->toBe(403);

    // User A (Unit SD) tries to access Unit B's Cetak Bukti Pengeluaran -> 403 Forbidden
    $response = $this->actingAs($userA)->get("/cetak-bukti-pengeluaran/{$buktiB->id}");
    expect($response->status())->toBe(403);
});

it('allows authorized unit user and keuangan to access cetak defisit and bukti pengeluaran', function () {
    $orgA = Organization::create(['nama_organization' => 'SD', 'nama_organization_full' => 'SD Santo Yakobus']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);

    $userA = User::create([
        'name' => 'Kepala Unit SD',
        'email' => 'ku_sd_ok@test.com',
        'password' => bcrypt('secret'),
    ]);
    $userA->assignRole('KEPALA_UNIT');
    $userA->organizations()->attach($orgA->id);

    $userKeuangan = User::create([
        'name' => 'Keuangan User',
        'email' => 'finance_ok@test.com',
        'password' => bcrypt('secret'),
    ]);
    $userKeuangan->assignRole('KEUANGAN');

    $prokerA = ProgramKerja::create([
        'id_organization' => $orgA->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Proker SD A',
    ]);
    $kegiatanA = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerA->id,
        'nama_kegiatan' => 'Kegiatan SD A',
    ]);
    $frekuensiA = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanA->id,
        'nama_sub_kegiatan' => 'Sub SD A',
    ]);

    $buktiA = BuktiPengeluaran::create([
        'no_bukti' => 'BKK/20260820/002',
        'tanggal' => '2026-08-20',
    ]);

    $defisitA = Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensiA->id,
        'id_bukti_pengeluaran' => $buktiA->id,
        'jumlah_defisit' => 300000,
        'jenis_pembayaran' => JenisPengembalian::CASH->value,
        'tanggal_pembayaran' => '2026-08-20',
        'sumber_defisit' => 'lpj',
    ]);

    // User A can access own unit's cetak defisit
    $this->actingAs($userA)->get("/cetak-defisit/{$defisitA->id}")->assertOk();

    // User A can access own unit's cetak bukti pengeluaran
    $this->actingAs($userA)->get("/cetak-bukti-pengeluaran/{$buktiA->id}")->assertOk();

    // Keuangan can access cetak defisit and bukti pengeluaran
    $this->actingAs($userKeuangan)->get("/cetak-defisit/{$defisitA->id}")->assertOk();
    $this->actingAs($userKeuangan)->get("/cetak-bukti-pengeluaran/{$buktiA->id}")->assertOk();
});
