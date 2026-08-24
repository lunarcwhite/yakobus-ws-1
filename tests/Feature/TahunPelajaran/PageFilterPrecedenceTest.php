<?php

use App\Models\AnggaranProgramKerja;
use App\Models\CashIn;
use App\Models\ItemAnggaran;
use App\Models\KategoriItemAnggaran;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\Scopes\ActiveTahunPelajaranScope;
use App\Models\SumberDana;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Budget\BudgetStat;
use App\Utils\Budget\LpjBudgetHelper;
use App\Utils\ProgramKerja\ProgramKerjaStat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('activity_log');
    Schema::dropIfExists('model_has_roles');
    Schema::dropIfExists('roles');
    Schema::dropIfExists('user_organization');
    Schema::dropIfExists('cash_ins');
    Schema::dropIfExists('pengajuan_anggaran_diambil');
    Schema::dropIfExists('rincian_item_pencairan_anggarans');
    Schema::dropIfExists('pengajuan_pencairan_anggarans');
    Schema::dropIfExists('realisasi_anggarans');
    Schema::dropIfExists('update_anggaran_program_kerja');
    Schema::dropIfExists('anggaran_program_kerja');
    Schema::dropIfExists('sumber_danas');
    Schema::dropIfExists('item_anggarans');
    Schema::dropIfExists('kategori_item_anggarans');
    Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('tahun_pelajaran');
    Schema::dropIfExists('users');

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
        $table->foreignId('id_unit')->nullable();
        $table->foreignId('tahun_pelajaran_id')->nullable();
        $table->timestamps();
    });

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

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password')->nullable();
        $table->timestamps();
    });

    Schema::create('roles', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('guard_name')->default('web');
        $table->timestamps();
    });

    Schema::create('model_has_roles', function (Blueprint $table) {
        $table->unsignedBigInteger('role_id');
        $table->string('model_type');
        $table->unsignedBigInteger('model_id');
        $table->primary(['role_id', 'model_id', 'model_type']);
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->boolean('is_tampilkan')->default(1);
        $table->decimal('anggaran_awal', 15, 2)->nullable();
        $table->decimal('anggaran_organization', 15, 2)->nullable();
        $table->integer('jumlah_siswa')->nullable();
        $table->decimal('anggaran_per_siswa', 15, 2)->nullable();
        $table->decimal('anggaran_event_peserta_didik', 15, 2)->nullable();
        $table->timestamps();
    });

    Schema::create('user_organization', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id');
        $table->foreignId('organization_id');
        $table->timestamps();
    });

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->boolean('is_active')->default(0);
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->string('nama_program_kerja')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->unsignedBigInteger('id_bidang')->nullable();
        $table->unsignedBigInteger('id_kategori_outcome')->nullable();
        $table->string('kode_program_kerja')->nullable();
        $table->string('status')->nullable();
        $table->integer('status_approval')->default(1);
        $table->integer('status_input_project')->default(1);
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('indikator_outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_outcome')->nullable();
        $table->timestamps();
    });

    Schema::create('siswas', function (Blueprint $table) {
        $table->id();
        $table->string('nama_lengkap')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->timestamps();
    });

    Schema::create('kelas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->unsignedBigInteger('id_sasaran_peserta')->nullable();
        $table->timestamps();
    });

    Schema::create('approval_lpj', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->integer('status_approved')->default(0);
        $table->timestamps();
    });

    Schema::create('employees', function (Blueprint $table) {
        $table->id();
        $table->string('nama')->nullable();
        $table->timestamps();
    });

    Schema::create('output_outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_outcome')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->foreignId('id_program_kerja');
        $table->date('tanggal_mulai_kegiatan')->nullable();
        $table->date('tanggal_selesai_kegiatan')->nullable();
        $table->boolean('is_active')->default(1);
        $table->timestamps();
    });

    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->foreignId('id_tanggal_pelaksanaan_kegiatan');
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->boolean('is_active')->default(1);
        $table->timestamps();
    });

    Schema::create('kategori_item_anggaran', function (Blueprint $table) {
        $table->id();
        $table->string('nama_kategori_item_anggaran');
        $table->timestamps();
    });

    Schema::create('item_anggaran', function (Blueprint $table) {
        $table->id();
        $table->foreignId('kategori_item_anggaran_id')->nullable();
        $table->string('nama_item_anggaran');
        $table->timestamps();
    });

    Schema::create('sumber_danas', function (Blueprint $table) {
        $table->id();
        $table->string('sumber_dana');
        $table->string('slug');
        $table->timestamps();
    });

    Schema::create('anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->foreignId('id_program_kerja');
        $table->foreignId('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->foreignId('id_item_anggaran')->nullable();
        $table->foreignId('id_sumber_dana')->nullable();
        $table->double('q1_kuantitas')->default(1);
        $table->double('q2_frekuensi')->default(1);
        $table->double('q3_volume')->default(1);
        $table->decimal('harga_satuan', 15, 2)->default(0);
        $table->decimal('total_budget_line', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->foreignId('id_program_kerja');
        $table->foreignId('id_anggaran_program_kerja')->nullable();
        $table->foreignId('id_tgl_event')->nullable();
        $table->foreignId('id_item_anggaran')->nullable();
        $table->foreignId('id_sumber_dana')->nullable();
        $table->double('q1_kuantitas')->default(1);
        $table->double('q2_frekuensi')->default(1);
        $table->double('q3_volume')->default(1);
        $table->decimal('harga_satuan', 15, 2)->default(0);
        $table->decimal('total_budget_line', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->foreignId('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->foreignId('id_tgl_frekuensi')->nullable();
        $table->decimal('total_pencairan', 15, 2)->default(0);
        $table->string('jenis_pencairan_anggaran')->default('Transfer Langsung');
        $table->integer('status_approval')->default(1);
        $table->timestamps();
    });

    Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->foreignId('id_pencairan_anggaran')->nullable();
        $table->foreignId('id_anggaran_program_kerja')->nullable();
        $table->foreignId('id_anggaran')->nullable();
        $table->decimal('jumlah_pengajuan', 15, 2)->default(0);
        $table->decimal('nominal_pencairan', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('pengajuan_anggaran_diambil', function (Blueprint $table) {
        $table->id();
        $table->foreignId('id_pengajuan_pencairan_anggaran');
        $table->decimal('jumlah_anggaran_yang_diambil', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('realisasi_anggarans', function (Blueprint $table) {
        $table->id();
        $table->foreignId('id_tgl_frekuensi')->nullable();
        $table->foreignId('id_item_anggaran')->nullable();
        $table->foreignId('id_pencairan_anggaran')->nullable();
        $table->double('q1_kuantitas')->default(1);
        $table->double('q2_frekuensi')->default(1);
        $table->double('q3_volume')->default(1);
        $table->decimal('harga_satuan', 15, 2)->default(0);
        $table->decimal('total', 15, 2)->default(0);
        $table->double('jumlah_q1_q2_q3')->default(1);
        $table->timestamps();
    });

    Schema::create('honor_non_ekskurs', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('honorable_id')->nullable();
        $table->string('honorable_type')->nullable();
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->double('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(0);
        $table->double('total_amount', 15, 2)->default(0);
        $table->unsignedTinyInteger('status_approval')->default(0);
        $table->timestamps();
    });

    Schema::create('rincian_honor', function (Blueprint $table) {
        $table->id();
        $table->string('bulan')->nullable();
        $table->string('kegiatan')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->date('tanggal')->nullable();
        $table->double('jumlah_honor', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('honor', function (Blueprint $table) {
        $table->id();
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('unit')->nullable();
        $table->string('ekstrakurikuler')->nullable();
        $table->double('fee', 15, 2)->default(0);
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->timestamps();
    });

    Schema::create('penggunaan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
        $table->unsignedBigInteger('id_item_anggaran')->nullable();
        $table->decimal('jumlah', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('program_kerja_investasis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('cash_ins', function (Blueprint $table) {
        $table->id();
        $table->foreignId('id_tanggal_frekuensi_pelaksanaan_project');
        $table->foreignId('id_pengajuan_pencairan_anggaran')->nullable();
        $table->decimal('jumlah_yang_dikembalikan', 15, 2)->default(0);
        $table->integer('jenis_pengembalian')->default(1);
        $table->string('sumber_pengembalian')->default('lpj');
        $table->date('tanggal_pengembalian')->nullable();
        $table->timestamps();
    });

    Role::create(['name' => 'SUPER_ADMIN']);
});

test('BudgetStat respects page-level tahun_pelajaran filter even when topbar active year is different', function () {
    $tp2024 = TahunPelajaran::create(['tahun_pelajaran' => '2024/2025', 'is_active' => false]);
    $tp2025 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $org = Organization::create(['nama_organization' => 'Unit SD']);

    $admin = User::create(['name' => 'Admin User', 'email' => 'admin@example.com']);
    $admin->assignRole('SUPER_ADMIN');
    $this->actingAs($admin);

    // Topbar selects Year 2025/2026
    session(['tahun_pelajaran_aktif' => $tp2025->id]);

    // Proker in 2024/2025
    $proker2024 = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Masa Lalu',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp2024->id,
        'status_approval' => \App\Enums\StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $event2024 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker2024->id,
        'tanggal_mulai_kegiatan' => '2024-09-10',
    ]);

    $katItem = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Operasional']);
    $item = ItemAnggaran::create(['nama_item_anggaran' => 'Kertas', 'kategori_item_anggaran_id' => $katItem->id]);
    $dana = SumberDana::create(['sumber_dana' => 'Yayasan', 'slug' => 'yayasan']);

    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker2024->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event2024->id,
        'id_item_anggaran' => $item->id,
        'id_sumber_dana' => $dana->id,
        'q1_kuantitas' => 1,
        'harga_satuan' => 5000000,
        'total_budget_line' => 5000000,
    ]);

    // Proker in 2025/2026
    $proker2025 = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Masa Kini',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp2025->id,
        'status_approval' => \App\Enums\StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $event2025 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker2025->id,
        'tanggal_mulai_kegiatan' => '2025-09-10',
    ]);

    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker2025->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event2025->id,
        'id_item_anggaran' => $item->id,
        'id_sumber_dana' => $dana->id,
        'q1_kuantitas' => 1,
        'harga_satuan' => 12000000,
        'total_budget_line' => 12000000,
    ]);

    // When page filter requests 2024/2025
    $stats2024 = BudgetStat::getBudgetPhasesPerCategory([
        'tahun_pelajaran' => $tp2024->id,
    ]);

    // Must return 5,000,000 for 2024/2025 instead of 0 or 12,000,000
    expect((float) $stats2024->sum('perencanaan'))->toBe(5000000.0);

    // When page filter requests 2025/2026
    $stats2025 = BudgetStat::getBudgetPhasesPerCategory([
        'tahun_pelajaran' => $tp2025->id,
    ]);
    expect((float) $stats2025->sum('perencanaan'))->toBe(12000000.0);
});

test('ProgramKerjaStat returns correct records when filtered by school year regardless of topbar session', function () {
    $tp2024 = TahunPelajaran::create(['tahun_pelajaran' => '2024/2025', 'is_active' => false]);
    $tp2025 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $org = Organization::create(['nama_organization' => 'Unit SMP']);

    $admin = User::create(['name' => 'Admin User', 'email' => 'admin@example.com']);
    $admin->assignRole('SUPER_ADMIN');
    $this->actingAs($admin);

    // Topbar set to 2025/2026
    session(['tahun_pelajaran_aktif' => $tp2025->id]);

    ProgramKerja::create([
        'nama_program_kerja' => 'Proker 2024',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp2024->id,
        'status_approval' => 1,
    ]);

    ProgramKerja::create([
        'nama_program_kerja' => 'Proker 2025',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp2025->id,
        'status_approval' => 1,
    ]);

    $query2024 = ProgramKerjaStat::getProgramKerjaStats(['tahun_pelajaran' => $tp2024->id]);
    expect($query2024->count())->toBe(1);
    expect($query2024->first()->nama_program_kerja)->toBe('Proker 2024');
});

test('LpjBudgetHelper calculates correctly for an event from past school year when topbar is set to current year', function () {
    $tp2024 = TahunPelajaran::create(['tahun_pelajaran' => '2024/2025', 'is_active' => false]);
    $tp2025 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $org = Organization::create(['nama_organization' => 'Unit SMA']);

    $admin = User::create(['name' => 'Admin User', 'email' => 'admin@example.com']);
    $admin->assignRole('SUPER_ADMIN');
    $this->actingAs($admin);

    // Topbar set to 2025/2026
    session(['tahun_pelajaran_aktif' => $tp2025->id]);

    $proker2024 = ProgramKerja::create([
        'nama_program_kerja' => 'Event 2024',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp2024->id,
        'status_approval' => \App\Enums\StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker2024->id,
        'tanggal_mulai_kegiatan' => '2024-10-01',
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2024-10-01',
    ]);

    $pencairan = \App\Models\PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'total_pencairan' => 3000000,
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'status_approval' => \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
    ]);

    $realisasi = \App\Models\RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $freq->id,
        'id_pencairan_anggaran' => $pencairan->id,
        'q1_kuantitas' => 1,
        'harga_satuan' => 2500000,
        'total' => 2500000,
    ]);

    // Total Anggaran
    $totalAnggaran = LpjBudgetHelper::calculateTotalAnggaran($freq);
    expect($totalAnggaran)->toBe(3000000.0);

    // Sisa Budget LPJ (3,000,000 - 2,500,000 = 500,000)
    $sisa = LpjBudgetHelper::calculateSisaBudgetLPJ($freq);
    expect($sisa)->toBe(500000.0);
});

test('Siswa and Bidang table queries can filter by specific school year without topbar conflict', function () {
    $tp2024 = TahunPelajaran::create(['tahun_pelajaran' => '2024/2025', 'is_active' => false]);
    $tp2025 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $org = Organization::create(['nama_organization' => 'Unit SD']);

    $admin = User::create(['name' => 'Admin User', 'email' => 'admin@example.com']);
    $admin->assignRole('SUPER_ADMIN');
    $this->actingAs($admin);

    session(['tahun_pelajaran_aktif' => $tp2025->id]);

    \App\Models\Siswa::create([
        'nama_lengkap' => 'Budi 2024',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp2024->id,
    ]);

    \App\Models\Siswa::create([
        'nama_lengkap' => 'Ani 2025',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp2025->id,
    ]);

    // Query mimicking SiswasTable filter
    $siswaQuery = \App\Models\Siswa::query();
    $siswaQuery->withoutGlobalScope(ActiveTahunPelajaranScope::class)
        ->where('siswas.id_tahun_pelajaran', $tp2024->id);

    expect($siswaQuery->count())->toBe(1);
    expect($siswaQuery->first()->nama_lengkap)->toBe('Budi 2024');

    \App\Models\Bidang::create([
        'nama_bidang' => 'Kurikulum 2024',
        'id_unit' => $org->id,
        'tahun_pelajaran_id' => $tp2024->id,
    ]);

    \App\Models\Bidang::create([
        'nama_bidang' => 'Kurikulum 2025',
        'id_unit' => $org->id,
        'tahun_pelajaran_id' => $tp2025->id,
    ]);

    // Query mimicking BidangsTable filter
    $bidangQuery = \App\Models\Bidang::query();
    $bidangQuery->withoutGlobalScope(ActiveTahunPelajaranScope::class)
        ->where('bidang.tahun_pelajaran_id', $tp2024->id);

    expect($bidangQuery->count())->toBe(1);
    expect($bidangQuery->first()->nama_bidang)->toBe('Kurikulum 2024');
});

