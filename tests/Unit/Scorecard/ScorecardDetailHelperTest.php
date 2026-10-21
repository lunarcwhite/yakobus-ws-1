<?php

namespace Tests\Unit\Scorecard;

use App\Enums\StatusApproval;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Models\AnggaranProgramKerja;
use App\Models\Employee;
use App\Models\IndikatorOutcome;
use App\Models\ItemAnggaran;
use App\Models\KategoriItemAnggaran;
use App\Models\Organization;
use App\Models\Outcome;
use App\Models\PengajuanHonor;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Scorecard\ScorecardDetailHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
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

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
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
            $table->unsignedBigInteger('id_peran')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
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

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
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
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->integer('jumlah_peserta')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->integer('status_perencanaan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('bi_weekly_dates')) {
        Schema::create('bi_weekly_dates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->string('hari1')->nullable();
            $table->string('hari2')->nullable();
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
            $table->string('nama_item_anggaran')->nullable();
            $table->unsignedBigInteger('kategori_item_anggaran_id')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->double('q1_kuantitas')->default(1);
            $table->double('q2_frekuensi')->default(1);
            $table->double('q3_volume')->default(1);
            $table->double('harga_satuan')->default(0);
            $table->double('total_budget_line')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('update_anggaran_program_kerja')) {
        Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->double('total_budget_line')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sumber_danas')) {
        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('honor_non_ekskurs')) {
        Schema::create('honor_non_ekskurs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_pengajuan_honor')->nullable();
            $table->double('jumlah_honor')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('honor')) {
        Schema::create('honor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('pelatih_id')->nullable();
            $table->unsignedBigInteger('id_pengajuan_honor')->nullable();
            $table->date('tanggal_pertemuan')->nullable();
            $table->integer('bulan')->nullable();
            $table->double('fee')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('honor_ekskurs')) {
        Schema::create('honor_ekskurs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('pelatih_id')->nullable();
            $table->unsignedBigInteger('id_pengajuan_honor')->nullable();
            $table->date('tanggal_pertemuan')->nullable();
            $table->integer('bulan')->nullable();
            $table->double('fee')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('fee_transports')) {
        Schema::create('fee_transports', function (Blueprint $table) {
            $table->id();
            $table->double('jumlah')->default(60000);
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
            $table->integer('status_approval')->default(StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value);
            $table->double('total_pencairan')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_pencairan_anggaran')) {
        Schema::create('pengajuan_pencairan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->double('nominal')->default(0);
            $table->integer('status_approval')->default(0);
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

    if (!Schema::hasTable('penggunaan_anggarans')) {
        Schema::create('penggunaan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->double('jumlah')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('realisasi_anggarans')) {
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->double('total')->default(0);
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

    if (!Schema::hasTable('pengajuan_honors')) {
        Schema::create('pengajuan_honors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('honorable_id')->nullable();
            $table->string('honorable_type')->nullable();
            $table->string('nama_employee')->nullable();
            $table->integer('bulan')->nullable();
            $table->integer('tahun')->nullable();
            $table->double('total_amount')->default(0);
            $table->integer('status_approval')->default(0);
            $table->timestamps();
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
});

it('returns correct structure and data for total_project key', function () {
    $org = Organization::create(['nama_organization' => 'Unit SD']);

    ProgramKerja::create([
        'nama_program_kerja' => 'Proker Lomba Renang',
        'id_organization' => $org->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    ProgramKerja::create([
        'nama_program_kerja' => 'Proker Robotik',
        'id_organization' => $org->id,
        'status_approval' => StatusApproval::DIAJUKAN_KE_PLH->value,
    ]);

    $data = ScorecardDetailHelper::getDetailData('total_project');

    expect($data['key'])->toBe('total_project');
    expect($data['title'])->toBe('Rincian Total Project');
    expect($data['summary'])->toBeArray();
    expect($data['distribution'])->toBeArray();
    expect($data['items'])->toHaveCount(2);
    expect($data['cta_url'])->not->toBeNull();
});

it('returns correct structure for approval_ed key', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMP']);

    ProgramKerja::create([
        'nama_program_kerja' => 'Proker Math Club',
        'id_organization' => $org->id,
        'status_approval' => StatusApproval::DIAJUKAN_KE_PLH->value,
    ]);

    $data = ScorecardDetailHelper::getDetailData('approval_ed');

    expect($data['key'])->toBe('approval_ed');
    expect($data['title'])->toContain('Approval Executive Director');
    expect($data['items'])->toHaveCount(1);
    expect($data['items'][0]['nama'])->toBe('Proker Math Club');
    expect($data['items'][0]['unit'])->toBe('Unit SMP');
    expect($data['items'][0]['jadwal_kegiatan'])->not->toBeNull();
});

it('returns correct structure for approval_ku key', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);

    ProgramKerja::create([
        'nama_program_kerja' => 'Proker Pensi SMA',
        'id_organization' => $org->id,
        'status_approval' => StatusApproval::DIAJUKAN->value,
    ]);

    $data = ScorecardDetailHelper::getDetailData('approval_ku');

    expect($data['key'])->toBe('approval_ku');
    expect($data['title'])->toContain('Approval Kepala Unit');
    expect($data['items'])->toHaveCount(1);
    expect($data['items'][0]['nama'])->toBe('Proker Pensi SMA');
    expect($data['items'][0]['jadwal_kegiatan'])->not->toBeNull();
});

it('returns correct structure for budget_pelaksanaan key', function () {
    $data = ScorecardDetailHelper::getDetailData('budget_pelaksanaan');

    expect($data['key'])->toBe('budget_pelaksanaan');
    expect($data['title'])->toContain('Rincian Serapan Pencairan');
    expect($data['summary'])->toBeArray();
    expect($data['categories'])->toBeArray();
    expect($data['cta_url'])->not->toBeNull();
});

it('returns correct structure for perencanaan_selesai key', function () {
    $org = Organization::create(['nama_organization' => 'Unit TK']);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Pentas TK',
        'id_organization' => $org->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Pentas Seni Anak',
        'tanggal_mulai_kegiatan' => now()->format('Y-m-d'),
        'tanggal_selesai_kegiatan' => now()->format('Y-m-d'),
    ]);

    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => now()->format('Y-m-d'),
        'tanggal_selesai' => now()->format('Y-m-d'),
        'status_perencanaan' => StatusPerencanaan::APPROVED->value,
    ]);

    $data = ScorecardDetailHelper::getDetailData('perencanaan_selesai');

    expect($data['key'])->toBe('perencanaan_selesai');
    expect($data['title'])->toContain('Rincian Perencanaan Selesai');
    expect($data['items'])->toHaveCount(1);
    expect($data['items'][0]['nama'])->toBe('Pentas Seni Anak');
    expect($data['items'][0]['status_label'])->toBe('Approved');
    expect($data['items'][0]['tanggal'])->not->toBeNull();
    expect($data['items'][0]['tanggal_color'])->toBeIn(['success', 'warning', 'danger', 'gray']);
    expect($data['items'][0]['frekuensi'])->not->toBeNull();
});

it('returns correct structure for budget_pelaporan key', function () {
    $data = ScorecardDetailHelper::getDetailData('budget_pelaporan');

    expect($data['key'])->toBe('budget_pelaporan');
    expect($data['title'])->toContain('Rincian Realisasi Pelaporan LPJ');
    expect($data['summary'])->toBeArray();
    expect($data['monthly'])->toBeArray();
});

it('returns correct structure for capaian_outcome key', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Olimpiade Fisika',
        'id_organization' => $org->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $outcome = Outcome::create([
        'id_program_kerja' => $proker->id,
        'outcome' => 'Juara Olimpiade',
        'kode_outcome' => 'OK1',
    ]);

    IndikatorOutcome::create([
        'id_outcome' => $outcome->id,
        'indikator_outcome' => 'Jumlah Medali Emas',
        'aktual' => '1 Medali Emas',
        'attachment' => 'sertifikat.pdf',
    ]);

    $data = ScorecardDetailHelper::getDetailData('capaian_outcome');

    expect($data['key'])->toBe('capaian_outcome');
    expect($data['title'])->toBe('Rincian Capaian Outcome');
    expect($data['summary'])->toBeArray();
    expect($data['items'])->toHaveCount(1);
    expect($data['items'][0]['nama'])->toBe('Proker Olimpiade Fisika');
});

it('returns correct structure for approval_keuangan key', function () {
    $org = Organization::create(['nama_organization' => 'Unit SD']);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Karyawisata',
        'id_organization' => $org->id,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Kunjungan Museum',
        'tanggal_mulai_kegiatan' => now()->format('Y-m-d'),
        'tanggal_selesai_kegiatan' => now()->format('Y-m-d'),
    ]);

    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => now()->format('Y-m-d'),
        'tanggal_selesai' => now()->format('Y-m-d'),
    ]);

    PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'total_pencairan' => 2500000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE->value,
    ]);

    PengajuanHonor::create([
        'id_program_kerja' => $proker->id,
        'nama_employee' => 'Pak Guru Budi',
        'bulan' => now()->month,
        'tahun' => now()->year,
        'total_amount' => 500000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
    ]);

    $data = ScorecardDetailHelper::getDetailData('approval_keuangan');

    expect($data['key'])->toBe('approval_keuangan');
    expect($data['title'])->toContain('Antrean Approval Finance');
    expect($data['pencairan'])->toHaveCount(1);
    expect($data['honor'])->toHaveCount(1);
    expect($data['pencairan'][0]['nominal'])->toBe('Rp 2.500.000');
    expect($data['pencairan'][0]['jadwal'])->not->toBeNull();
    expect($data['pencairan'][0]['jadwal_color'])->toBeIn(['success', 'warning', 'danger', 'gray']);
    expect($data['pencairan'][0]['frekuensi'])->not->toBeNull();
    expect($data['honor'][0]['nominal'])->toBe('Rp 500.000');

    $summaryLabels = collect($data['summary'])->pluck('value', 'label');
    expect($summaryLabels['Total Antrean'])->toBe(2);
    expect($summaryLabels['Total Pengajuan'])->toBe('Rp 3.000.000');
    expect($summaryLabels['Pengajuan Pencairan'])->toBe('1 (Rp 2.500.000)');
    expect($summaryLabels['Pengajuan Honor'])->toBe('1 (Rp 500.000)');

    $honorSummary = collect($data['summary'])->firstWhere('label', 'Pengajuan Honor');
    $honorUrl = $honorSummary['url'] ?? null;

    expect($honorUrl)->not->toBeNull()
        ->and($data['secondary_cta_url'] ?? null)->toBe($honorUrl)
        ->and($honorUrl)->toContain('/honor/cetak-rekap');

    parse_str((string) parse_url($honorUrl, PHP_URL_QUERY), $honorQuery);

    expect($honorQuery)->toMatchArray([
        'format' => 'per-kegiatan',
        'organization' => 'all',
        'bulan' => 'all',
        'status' => 'pending_finance',
        'in_out' => 'all',
        'source' => 'all',
    ]);

    $rendered = view('filament.widgets.scorecard.scorecard-detail-modal', [
        'data' => $data,
        'key' => 'approval_keuangan',
    ])->render();

    expect($rendered)->toContain('honor/cetak-rekap')
        ->and($rendered)->toContain('Buka Rekap Honor (Menunggu Finance)')
        ->and($rendered)->toContain('Buka Rekap Honor');
});

it('handles unknown key gracefully with fallback structure', function () {
    $data = ScorecardDetailHelper::getDetailData('unknown_scorecard_key');

    expect($data['title'])->toBe('Rincian Data');
    expect($data['summary'])->toBeEmpty();
    expect($data['items'])->toBeEmpty();
});

it('calculates approval_keuangan count in ScorecardCalculator accurately', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Lomba Sains',
        'id_organization' => $org->id,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Workshop Robotik',
        'tanggal_mulai_kegiatan' => now()->format('Y-m-d'),
        'tanggal_selesai_kegiatan' => now()->format('Y-m-d'),
    ]);

    PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'total_pencairan' => 1500000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE->value,
    ]);

    PengajuanHonor::create([
        'id_program_kerja' => $proker->id,
        'nama_employee' => 'Pelatih Robotik',
        'bulan' => now()->month,
        'tahun' => now()->year,
        'total_amount' => 750000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
    ]);

    Cache::flush();
    $stats = \App\Utils\Scorecard\ScorecardCalculator::getScorecardStats();

    expect($stats)->toHaveKey('approval_keuangan');
    expect($stats['approval_keuangan']['count'])->toBeGreaterThanOrEqual(2);
});

