<?php

use App\Models\AnggaranProgramKerja;
use App\Models\ApprovalProposal;
use App\Models\Bidang;
use App\Models\Organization;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\Scopes\ActiveTahunPelajaranScope;
use App\Models\Siswa;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('rincian_item_pencairan_anggarans');
    Schema::dropIfExists('pengajuan_pencairan_anggarans');
    Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::dropIfExists('anggaran_program_kerja');
    Schema::dropIfExists('approval_proposal');
    Schema::dropIfExists('siswas');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('activity_log');
    Schema::dropIfExists('tahun_pelajaran');

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->timestamps();
    });

    Schema::create('activity_log', function (Blueprint $table) {
        $table->id();
        $table->string('log_name')->nullable();
        $table->text('description');
        $table->nullableMorphs('subject', 'subject');
        $table->nullableMorphs('causer', 'causer');
        $table->json('properties')->nullable();
        $table->uuid('batch_uuid')->nullable();
        $table->string('event')->nullable();
        $table->timestamps();
    });

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->boolean('is_active')->default(0);
        $table->timestamps();
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tahun_pelajaran');
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('nama_program_kerja');
        $table->string('kode_program_kerja')->nullable();
        $table->string('status_approval')->nullable();
        $table->string('status_input_project')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('tahun_pelajaran_id');
        $table->string('nama_bidang')->nullable();
        $table->timestamps();
    });

    Schema::create('siswas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tahun_pelajaran');
        $table->string('nama_lengkap');
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->string('nama_kegiatan');
        $table->timestamps();
    });

    Schema::create('anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->integer('q1_kuantitas')->default(1);
        $table->integer('q2_frekuensi')->default(1);
        $table->integer('q3_volume')->default(1);
        $table->decimal('harga_satuan', 15, 2)->default(0);
        $table->decimal('total_budget_line', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->string('status_approved')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
        $table->string('nama_sub_kegiatan')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->decimal('total_pencairan', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_pencairan_anggaran');
        $table->unsignedBigInteger('id_anggaran')->nullable();
        $table->decimal('jumlah_pengajuan', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('realisasi_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->unsignedBigInteger('id_item_anggaran')->nullable();
        $table->decimal('total', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('honor', function (Blueprint $table) {
        $table->id();
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('ekstrakurikuler')->nullable();
        $table->float('fee')->nullable();
        $table->timestamps();
    });

    Schema::create('rincian_honor', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
        $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->string('bulan')->nullable();
        $table->float('jumlah_honor')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('honorable_id');
        $table->string('honorable_type');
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
        $table->dateTime('submitted_at')->nullable();
        $table->dateTime('approved_at')->nullable();
        $table->dateTime('rejected_at')->nullable();
        $table->text('catatan')->nullable();
        $table->string('source')->nullable();
        $table->string('tanggal')->nullable();
        $table->integer('tahun')->nullable();
        $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
        $table->timestamps();
    });
});

test('TahunPelajaran enforces single-active on saving', function () {
    $tp1 = TahunPelajaran::create(['tahun_pelajaran' => '2024/2025', 'is_active' => true]);
    $tp2 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => false]);
    $tp3 = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => false]);

    expect(TahunPelajaran::where('is_active', true)->count())->toBe(1)
        ->and(TahunPelajaran::where('is_active', true)->first()->id)->toBe($tp1->id);

    // Activate tp3
    $tp3->is_active = true;
    $tp3->save();

    expect(TahunPelajaran::where('is_active', true)->count())->toBe(1)
        ->and(TahunPelajaran::where('is_active', true)->first()->id)->toBe($tp3->id)
        ->and(TahunPelajaran::find($tp1->id)->is_active)->toBeFalse();
});

test('TahunPelajaran currentId returns active year and supports session override for privileged users', function () {
    $tp1 = TahunPelajaran::create(['tahun_pelajaran' => '2024/2025', 'is_active' => false]);
    $tp2 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    // 1. Without auth & session: returns active year ID
    expect(TahunPelajaran::currentId())->toBe($tp2->id);

    // 2. With privileged user and session override
    $admin = new User(['name' => 'Admin']);
    $this->actingAs($admin);

    session(['tahun_pelajaran_aktif' => $tp1->id]);
    expect(TahunPelajaran::currentId())->toBe($tp1->id);

    session()->forget('tahun_pelajaran_aktif');
    expect(TahunPelajaran::currentId())->toBe($tp2->id);
});

test('ActiveTahunPelajaranScope automatically filters direct column models', function () {
    $tp1 = TahunPelajaran::create(['tahun_pelajaran' => '2024/2025', 'is_active' => false]);
    $tp2 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    ProgramKerja::create(['id_tahun_pelajaran' => $tp1->id, 'nama_program_kerja' => 'Proker Lama']);
    ProgramKerja::create(['id_tahun_pelajaran' => $tp2->id, 'nama_program_kerja' => 'Proker Aktif']);

    Bidang::create(['tahun_pelajaran_id' => $tp1->id, 'nama_bidang' => 'Bidang Lama']);
    Bidang::create(['tahun_pelajaran_id' => $tp2->id, 'nama_bidang' => 'Bidang Aktif']);

    Siswa::create(['id_tahun_pelajaran' => $tp1->id, 'nama_lengkap' => 'Siswa Lama']);
    Siswa::create(['id_tahun_pelajaran' => $tp2->id, 'nama_lengkap' => 'Siswa Aktif']);

    // Default query: only active year
    expect(ProgramKerja::count())->toBe(1)
        ->and(ProgramKerja::first()->nama_program_kerja)->toBe('Proker Aktif')
        ->and(Bidang::count())->toBe(1)
        ->and(Bidang::first()->nama_bidang)->toBe('Bidang Aktif')
        ->and(Siswa::count())->toBe(1)
        ->and(Siswa::first()->nama_lengkap)->toBe('Siswa Aktif');

    // With bypass scope: sees all
    expect(ProgramKerja::withoutGlobalScope(ActiveTahunPelajaranScope::class)->count())->toBe(2)
        ->and(Bidang::withoutGlobalScope(ActiveTahunPelajaranScope::class)->count())->toBe(2)
        ->and(Siswa::withoutGlobalScope(ActiveTahunPelajaranScope::class)->count())->toBe(2);
});

test('ActiveTahunPelajaranScope automatically filters multi-hop relational models', function () {
    $tp1 = TahunPelajaran::create(['tahun_pelajaran' => '2024/2025', 'is_active' => false]);
    $tp2 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $pk1 = ProgramKerja::create(['id_tahun_pelajaran' => $tp1->id, 'nama_program_kerja' => 'Proker Lama']);
    $pk2 = ProgramKerja::create(['id_tahun_pelajaran' => $tp2->id, 'nama_program_kerja' => 'Proker Aktif']);

    // Level 2 (1-hop via programKerja)
    $ev1 = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $pk1->id, 'nama_kegiatan' => 'Event Lama']);
    $ev2 = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $pk2->id, 'nama_kegiatan' => 'Event Aktif']);

    AnggaranProgramKerja::create(['id_program_kerja' => $pk1->id, 'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1, 'harga_satuan' => 100000]);
    AnggaranProgramKerja::create(['id_program_kerja' => $pk2->id, 'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1, 'harga_satuan' => 200000]);

    ApprovalProposal::create(['id_program_kerja' => $pk1->id]);
    ApprovalProposal::create(['id_program_kerja' => $pk2->id]);

    expect(TanggalPelaksanaanKegiatan::count())->toBe(1)
        ->and(TanggalPelaksanaanKegiatan::first()->nama_kegiatan)->toBe('Event Aktif')
        ->and(AnggaranProgramKerja::count())->toBe(1)
        ->and((float) AnggaranProgramKerja::first()->total_budget_line)->toBe(200000.0)
        ->and(ApprovalProposal::count())->toBe(1);

    // Level 3 (2-hop via tanggalPelaksanaanKegiatan.programKerja)
    $freq1 = TanggalFrekuensiPelaksanaanProject::create(['id_tanggal_pelaksanaan_kegiatan' => $ev1->id, 'nama_sub_kegiatan' => 'Freq Lama']);
    $freq2 = TanggalFrekuensiPelaksanaanProject::create(['id_tanggal_pelaksanaan_kegiatan' => $ev2->id, 'nama_sub_kegiatan' => 'Freq Aktif']);

    expect(TanggalFrekuensiPelaksanaanProject::count())->toBe(1)
        ->and(TanggalFrekuensiPelaksanaanProject::first()->nama_sub_kegiatan)->toBe('Freq Aktif');

    // Dual FK PengajuanPencairanAnggaran
    // Pencairan 1 via event (Lama)
    PengajuanPencairanAnggaran::create(['id_tanggal_pelaksanaan_kegiatan' => $ev1->id, 'total_pencairan' => 50000]);
    // Pencairan 2 via event (Aktif)
    PengajuanPencairanAnggaran::create(['id_tanggal_pelaksanaan_kegiatan' => $ev2->id, 'total_pencairan' => 150000]);
    // Pencairan 3 via freq (Aktif)
    PengajuanPencairanAnggaran::create(['id_tgl_frekuensi' => $freq2->id, 'total_pencairan' => 250000]);

    expect(PengajuanPencairanAnggaran::count())->toBe(2)
        ->and(PengajuanPencairanAnggaran::withoutGlobalScope(ActiveTahunPelajaranScope::class)->count())->toBe(3);
});

test('ActiveTahunPelajaranScope filters PengajuanHonor and HonorEkskur to active school year', function () {
    $tp1 = TahunPelajaran::create(['tahun_pelajaran' => '2024/2025', 'is_active' => false]);
    $tp2 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $pk1 = ProgramKerja::create(['id_tahun_pelajaran' => $tp1->id, 'nama_program_kerja' => 'Proker Lama']);
    $pk2 = ProgramKerja::create(['id_tahun_pelajaran' => $tp2->id, 'nama_program_kerja' => 'Proker Aktif']);

    $ev1 = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $pk1->id, 'nama_kegiatan' => 'Event Lama']);
    $ev2 = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $pk2->id, 'nama_kegiatan' => 'Event Aktif']);

    // 1. Non-Ekskur Honor
    $honorNonEkskur1 = \App\Models\HonorNonEkskur::create([
        'id_tanggal_pelaksanaan_kegiatan' => $ev1->id,
        'bulan' => '8',
        'jumlah_honor' => 100000,
    ]);
    $ph1 = \App\Models\PengajuanHonor::withoutGlobalScopes()->where('honorable_id', $honorNonEkskur1->id)->where('honorable_type', \App\Models\HonorNonEkskur::class)->first();
    if ($ph1) {
        $ph1->update(['status_approval' => \App\Enums\StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT]);
    }

    $honorNonEkskur2 = \App\Models\HonorNonEkskur::create([
        'id_tanggal_pelaksanaan_kegiatan' => $ev2->id,
        'bulan' => '8',
        'jumlah_honor' => 200000,
    ]);
    $ph2 = \App\Models\PengajuanHonor::withoutGlobalScopes()->where('honorable_id', $honorNonEkskur2->id)->where('honorable_type', \App\Models\HonorNonEkskur::class)->first();
    if ($ph2) {
        $ph2->update(['status_approval' => \App\Enums\StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT]);
    }

    // 2. Ekskur Honor
    $honorEkskur1 = \App\Models\HonorEkskur::create([
        'id_program_kerja' => $pk1->id,
        'bulan' => '8',
        'ekstrakurikuler' => 'Ekskur Basket Lama',
        'fee' => 150000,
    ]);
    // ph3 auto-created by HonorEkskur booted hook, set status to DIAPPROVE_KEPALA_UNIT
    $ph3 = \App\Models\PengajuanHonor::withoutGlobalScopes()->where('honorable_id', $honorEkskur1->id)->where('honorable_type', \App\Models\HonorEkskur::class)->first();
    if ($ph3) {
        $ph3->update(['status_approval' => \App\Enums\StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT]);
    }

    $honorEkskur2 = \App\Models\HonorEkskur::create([
        'id_program_kerja' => $pk2->id,
        'bulan' => '8',
        'ekstrakurikuler' => 'Ekskur Basket Aktif',
        'fee' => 250000,
    ]);
    $ph4 = \App\Models\PengajuanHonor::withoutGlobalScopes()->where('honorable_id', $honorEkskur2->id)->where('honorable_type', \App\Models\HonorEkskur::class)->first();
    if ($ph4) {
        $ph4->update(['status_approval' => \App\Enums\StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT]);
    }

    // Query PengajuanHonor: only active year records returned!
    $activeHonors = \App\Models\PengajuanHonor::all();
    expect($activeHonors->pluck('honorable_id')->toArray())->toContain($honorNonEkskur2->id)
        ->and($activeHonors->pluck('honorable_id')->toArray())->toContain($honorEkskur2->id)
        ->and($activeHonors->pluck('honorable_id')->toArray())->not->toContain($honorNonEkskur1->id)
        ->and($activeHonors->pluck('honorable_id')->toArray())->not->toContain($honorEkskur1->id);

    // HonorEkskur model itself is scoped
    expect(\App\Models\HonorEkskur::count())->toBe(1)
        ->and(\App\Models\HonorEkskur::first()->ekstrakurikuler)->toBe('Ekskur Basket Aktif')
        ->and(\App\Models\HonorNonEkskur::count())->toBe(1);
});

