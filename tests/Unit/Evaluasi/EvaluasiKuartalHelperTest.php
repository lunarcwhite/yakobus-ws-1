<?php

namespace Tests\Unit\Evaluasi;

use App\Models\ApprovalProposal;
use App\Models\KegiatanOutputKunci;
use App\Models\LinimasaProgramKerja;
use App\Models\Organization;
use App\Models\Outcome;
use App\Models\OutputKunciFrekuensiKegiatan;
use App\Models\OutputOutcome;
use App\Models\ProgramKerja;
use App\Models\QuartalDate;
use App\Models\RincianPesertaEventFrekuensi;
use App\Models\SasaranPesertaEventFrekuensi;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Evaluasi\EvaluasiKuartalHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('quartal_dates')) {
        Schema::create('quartal_dates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_quartal')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->boolean('status_active')->default(false);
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
            $table->decimal('anggaran_awal', 15, 2)->default(0);
            $table->decimal('anggaran_organization', 15, 2)->default(0);
            $table->integer('jumlah_siswa')->default(0);
            $table->decimal('anggaran_per_siswa', 15, 2)->default(0);
            $table->decimal('anggaran_event_peserta_didik', 15, 2)->default(0);
            $table->string('kategori')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_tampilkan')->default(true);
            $table->timestamp('tanggal_kunci_design_phase')->nullable();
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

    if (!Schema::hasTable('sumber_danas')) {
        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_sumber_dana')->nullable();
            $table->string('slug')->nullable();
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

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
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
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('output_outcome')) {
        Schema::create('output_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->string('target')->nullable();
            $table->string('output_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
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
            $table->integer('frekuensi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('approval_proposal')) {
        Schema::create('approval_proposal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->dateTime('stamp_diajukan_ke_kepala_unit')->nullable();
            $table->integer('status_approved')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->dateTime('pelaksanaan_submitted_at')->nullable();
            $table->dateTime('lpj_submitted_at')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kegiatan_output_kuncis')) {
        Schema::create('kegiatan_output_kuncis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_output_outcome')->nullable();
            $table->string('target')->nullable();
            $table->string('output_kunci')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('linimasa_program_kerjas')) {
        Schema::create('linimasa_program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('kegiatan')->nullable();
            $table->date('rencana_selesai')->nullable();
            $table->dateTime('aktual_selesai')->nullable();
            $table->integer('status')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->decimal('total_pencairan', 15, 2)->default(0);
            $table->integer('status_approval')->default(0);
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_item_pencairan_anggarans')) {
        Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->text('keterangan')->nullable();
            $table->double('jumlah_pengajuan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('realisasi_anggarans')) {
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->decimal('total', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->string('input_phase')->nullable();
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->decimal('q1_kuantitas', 15, 2)->default(1);
            $table->decimal('q2_frekuensi', 15, 2)->default(1);
            $table->decimal('q3_volume', 15, 2)->default(1);
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('update_anggaran_program_kerja')) {
        Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->decimal('q1_kuantitas', 15, 2)->default(1);
            $table->decimal('q2_frekuensi', 15, 2)->default(1);
            $table->decimal('q3_volume', 15, 2)->default(1);
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('activity_log')) {
        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->string('log_name')->nullable();
            $table->text('description')->nullable();
            $table->nullableMorphs('subject', 'subject');
            $table->string('event')->nullable();
            $table->json('properties')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('output_kunci_frekuensi_kegiatans')) {
        Schema::create('output_kunci_frekuensi_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_output_outcome')->nullable();
            $table->string('target')->nullable();
            $table->text('output_kunci')->nullable();
            $table->string('attachment')->nullable();
            $table->text('aktual')->nullable();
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

    if (!Schema::hasTable('sasaran_peserta_event_frekuensis')) {
        Schema::create('sasaran_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event_frekuensi')->nullable();
            $table->integer('jumlah_peserta')->default(0);
            $table->integer('realisasi_peserta')->nullable();
            $table->timestamps();
        });
    }
});

it('returns correct quartal period', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
    ]);

    $q1 = EvaluasiKuartalHelper::getQuartalPeriod('Q1', $tp->id);
    expect($q1['name'])->toBe('Q1');
    expect($q1['start'])->toBe('2026-07-01');
    expect($q1['end'])->toBe('2026-09-30');

    $all = EvaluasiKuartalHelper::getQuartalPeriod('ALL', $tp->id);
    expect($all['name'])->toBe('ALL');
});

it('calculates summary metrics structure with test data', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
    ]);

    $org = Organization::create(['nama_organization' => 'Unit SD', 'is_active' => true, 'is_tampilkan' => true]);
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker Test', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);
    
    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Lomba',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-08-15',
        'tanggal_selesai_kegiatan' => '2026-08-16',
    ]);

    // Proposal submitted 20 days before event (> 2 weeks)
    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'stamp_diajukan_ke_kepala_unit' => '2026-07-20 10:00:00',
    ]);

    $metrics = EvaluasiKuartalHelper::getSummaryMetrics('Q1', null, $tp->id);

    expect($metrics)->toHaveKeys(['period', 'total_events', 'proposals', 'budgets', 'outputs', 'linimasa', 'lpj']);
    expect($metrics['total_events'])->toBe(1);
    expect($metrics['proposals']['total'])->toBe(1);
    expect($metrics['proposals']['more_than_2_weeks'])->toBe(1);
    expect($metrics['proposals']['pct_more_than_2_weeks'])->toBe(100.0);
});

it('calculates rekap per unit properly', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
    ]);

    $org = Organization::create(['nama_organization' => 'Unit SMA', 'is_active' => true, 'is_tampilkan' => true]);
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker SMA', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);
    
    TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event SMA',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-08-01',
        'tanggal_selesai_kegiatan' => '2026-08-02',
    ]);

    $rekap = EvaluasiKuartalHelper::getRekapPerUnit('Q1', $tp->id);

    expect($rekap)->toBeArray();
    expect($rekap)->toHaveKey($org->id);
    expect($rekap[$org->id]['nama'])->toBe('Unit SMA');
    expect($rekap[$org->id]['total_event'])->toBe(1);
    expect($rekap[$org->id])->toHaveKeys([
        'prop_unsubmitted_budget',
        'prop_no_proposal_free',
        'budget_zero',
    ]);
});

it('generates valid excel export file', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
    ]);

    $filePath = EvaluasiKuartalHelper::generateExcelFile('Q1', null, $tp->id);

    expect(file_exists($filePath))->toBeTrue();
    expect(str_replace('\\', '/', $filePath))->toStartWith(str_replace('\\', '/', storage_path('app/exports')));
    expect(filesize($filePath))->toBeGreaterThan(0);

    if (file_exists($filePath)) {
        @unlink($filePath);
    }
});

it('returns detailed drill-down data with audit source and accountability reasons for proposal pillar', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
    ]);

    $org = Organization::create(['nama_organization' => 'Unit SD', 'is_active' => true, 'is_tampilkan' => true]);
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker SD', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);

    $ev1 = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Tepat Waktu',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-08-20',
        'tanggal_selesai_kegiatan' => '2026-08-21',
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $ev1->id,
        'stamp_diajukan_ke_kepala_unit' => '2026-08-01 09:00:00', // 19 days before (> 14 days)
    ]);

    $ev2 = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Terlambat Pasca Event',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-08-10',
        'tanggal_selesai_kegiatan' => '2026-08-11',
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $ev2->id,
        'stamp_diajukan_ke_kepala_unit' => '2026-08-15 09:00:00', // After event started
    ]);

    $drilldown = EvaluasiKuartalHelper::getDrillDownData('proposal', 'all', 'Q1', null, $tp->id);

    expect($drilldown['pillar'])->toBe('proposal');
    expect($drilldown['title'])->toContain('Audit Pengajuan Proposal');
    expect($drilldown['source_info'])->toHaveKeys(['tabel', 'kolom', 'rumus']);
    expect($drilldown['source_info']['tabel'])->toContain('approval_proposal');
    expect($drilldown['items'])->toHaveCount(2);

    $item1 = collect($drilldown['items'])->firstWhere('nama_kegiatan', 'Event Tepat Waktu');
    expect($item1['type'])->toBe('more_than_2_weeks');
    expect($item1['audit_reason'])->toContain('Memenuhi batas kepatuhan perencanaan');

    $item2 = collect($drilldown['items'])->firstWhere('nama_kegiatan', 'Event Terlambat Pasca Event');
    expect($item2['type'])->toBe('after_event');
    expect($item2['audit_reason'])->toContain('namun proposal baru diajukan');
});

it('returns detailed drill-down data with audit source for budget, output, linimasa, and lpj pillars', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
    ]);

    $org = Organization::create(['nama_organization' => 'Unit SMP', 'is_active' => true, 'is_tampilkan' => true]);
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker SMP', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);

    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event SMP Multi Audit',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-08-10',
        'tanggal_selesai_kegiatan' => '2026-08-11',
    ]);

    // Budget: Desain 100k (UpdateAnggaranProgramKerja) vs Perencanaan 150k (AnggaranProgramKerja) -> increased
    \App\Models\UpdateAnggaranProgramKerja::create([
        'id_tgl_event' => $event->id,
        'harga_satuan' => 100000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
    ]);
    \App\Models\AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'harga_satuan' => 150000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
    ]);

    $budgetAudit = EvaluasiKuartalHelper::getDrillDownData('budget', 'all', 'Q1', null, $tp->id);
    expect($budgetAudit['title'])->toContain('Audit Stabilitas Pagu Anggaran');
    expect($budgetAudit['source_info']['tabel'])->toContain('anggaran_program_kerja');
    expect($budgetAudit['items'])->toHaveCount(1);
    expect($budgetAudit['items'][0]['type'])->toBe('increased');
    expect($budgetAudit['items'][0]['status_color'])->toBe('warning');
    expect($budgetAudit['items'][0]['audit_reason'])->toContain('meningkat');

    // Linimasa: 1 late task
    LinimasaProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'kegiatan' => 'Task Koordinasi',
        'rencana_selesai' => '2026-08-01',
        'aktual_selesai' => '2026-08-05 10:00:00', // late 4 days
        'status' => 1,
    ]);

    $linimasaAudit = EvaluasiKuartalHelper::getDrillDownData('linimasa', 'all', 'Q1', null, $tp->id);
    expect($linimasaAudit['title'])->toContain('Audit Kedisiplinan Linimasa');
    expect($linimasaAudit['items'])->toHaveCount(1);
    expect($linimasaAudit['items'][0]['type'])->toBe('late');
    expect($linimasaAudit['items'][0]['audit_reason'])->toContain('terlambat');

    // LPJ: 1 frequency finished 2026-08-11, not submitted, has approved pencairan
    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-08-10',
        'tanggal_selesai' => '2026-08-11',
        'lpj_submitted_at' => null,
    ]);
    \App\Models\PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'total_pencairan' => 2500000,
        'status_approval' => \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
    ]);

    $lpjAudit = EvaluasiKuartalHelper::getDrillDownData('lpj', 'all', 'Q1', null, $tp->id);
    expect($lpjAudit['title'])->toContain('Audit Kepatuhan Penyelesaian LPJ');
    expect($lpjAudit['items'])->toHaveCount(1);
    expect($lpjAudit['items'][0]['pencairan_nominal'])->toBe('Rp 2.500.000');
    expect($lpjAudit['items'][0]['pencairan_status_label'])->toBe('Disetujui Keuangan');
    expect($lpjAudit['items'][0]['audit_reason'])->not->toBeEmpty();
});

it('tracks unsubmitted budgeted events and zero-budget events accurately in proposal and budget drilldown', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
    ]);

    $org = Organization::create(['nama_organization' => 'Unit SD', 'is_active' => true, 'is_tampilkan' => true]);
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker SD', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);

    // Event 1: Ada Proposal & Ada Budget
    $ev1 = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Lengkap',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-08-10',
        'tanggal_selesai_kegiatan' => '2026-08-11',
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $ev1->id,
        'stamp_diajukan_ke_kepala_unit' => '2026-07-20 09:00:00', // On time (> 14 days)
    ]);
    \App\Models\AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $ev1->id,
        'harga_satuan' => 5000000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
    ]);

    // Event 2: Beranggaran TAPI Belum Ada Proposal (Wajib Dana)
    $ev2 = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Beranggaran Tanpa Proposal',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-08-15',
        'tanggal_selesai_kegiatan' => '2026-08-16',
    ]);
    \App\Models\AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $ev2->id,
        'harga_satuan' => 10000000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
    ]);

    // Event 3: Non-Anggaran (Rp 0) & Tanpa Proposal
    $ev3 = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Rutin Non Biaya',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-08-20',
        'tanggal_selesai_kegiatan' => '2026-08-20',
    ]);

    // Cek getSummaryMetrics
    $summary = EvaluasiKuartalHelper::getSummaryMetrics('Q1', $org->id, $tp->id);
    expect($summary['total_events'])->toBe(3);
    expect($summary['proposals']['total'])->toBe(1);
    expect($summary['proposals']['unsubmitted_budget'])->toBe(1);
    expect($summary['proposals']['no_proposal_free'])->toBe(1);
    expect($summary['budgets']['total_events'])->toBe(2);
    expect($summary['budgets']['zero_budget'])->toBe(1);

    $filtered = EvaluasiKuartalHelper::getSummaryMetrics('Q1', $org->id, $tp->id, null, true);
    expect($filtered['total_events'])->toBe(2)
        ->and($filtered['budgets']['zero_budget'])->toBe(0);
    $filteredDrill = EvaluasiKuartalHelper::getDrillDownData('proposal', 'all', 'Q1', $org->id, $tp->id, null, true);
    expect($filteredDrill['items'])->toHaveCount(2);
    $filteredRekap = EvaluasiKuartalHelper::getRekapPerUnit('Q1', $tp->id, $org->id, null, true);
    expect($filteredRekap[$org->id]['budget_zero'])->toBe(0);
    $excel = EvaluasiKuartalHelper::generateExcelFile('Q1', $org->id, $tp->id, null, true);
    $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($excel)->getSheetByName('Rekapitulasi Per Unit');
    expect((int) $sheet->getCell('C6')->getValue())->toBe(2);
    unlink($excel);

    // Cek drill-down proposal
    $propDrill = EvaluasiKuartalHelper::getDrillDownData('proposal', 'all', 'Q1', $org->id, $tp->id);
    expect($propDrill['items'])->toHaveCount(3);
    $itemUnsub = collect($propDrill['items'])->firstWhere('nama_kegiatan', 'Event Beranggaran Tanpa Proposal');
    expect($itemUnsub['type'])->toBe('unsubmitted_budget');
    expect($itemUnsub['status_label'])->toContain('Belum Diajukan (Wajib Dana)');
    expect($itemUnsub['audit_reason'])->toContain('WAJIB mengajukan proposal agar dana dapat dicairkan');

    $itemFree = collect($propDrill['items'])->firstWhere('nama_kegiatan', 'Event Rutin Non Biaya');
    expect($itemFree['type'])->toBe('no_proposal_free');
    expect($itemFree['status_label'])->toContain('Kegiatan Non-Biaya');

    // Cek drill-down budget
    $budgetDrill = EvaluasiKuartalHelper::getDrillDownData('budget', 'all', 'Q1', $org->id, $tp->id);
    expect($budgetDrill['items'])->toHaveCount(3);
    $itemZero = collect($budgetDrill['items'])->firstWhere('nama_kegiatan', 'Event Rutin Non Biaya');
    expect($itemZero['type'])->toBe('zero_budget');
    expect($itemZero['status_label'])->toContain('Non-Anggaran');
});

it('supports multi-select unit filtering across summary, rekap, drilldown, and excel', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
    ]);

    $org1 = Organization::create(['nama_organization' => 'Unit TK', 'is_active' => true, 'is_tampilkan' => true]);
    $org2 = Organization::create(['nama_organization' => 'Unit SD', 'is_active' => true, 'is_tampilkan' => true]);
    $org3 = Organization::create(['nama_organization' => 'Unit SMA', 'is_active' => true, 'is_tampilkan' => true]);

    $proker1 = ProgramKerja::create(['nama_program_kerja' => 'Proker TK', 'id_organization' => $org1->id, 'id_tahun_pelajaran' => $tp->id]);
    $proker2 = ProgramKerja::create(['nama_program_kerja' => 'Proker SD', 'id_organization' => $org2->id, 'id_tahun_pelajaran' => $tp->id]);
    $proker3 = ProgramKerja::create(['nama_program_kerja' => 'Proker SMA', 'id_organization' => $org3->id, 'id_tahun_pelajaran' => $tp->id]);

    TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event TK',
        'id_program_kerja' => $proker1->id,
        'tanggal_mulai_kegiatan' => '2026-08-01',
        'tanggal_selesai_kegiatan' => '2026-08-02',
    ]);
    TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event SD',
        'id_program_kerja' => $proker2->id,
        'tanggal_mulai_kegiatan' => '2026-08-10',
        'tanggal_selesai_kegiatan' => '2026-08-11',
    ]);
    TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event SMA',
        'id_program_kerja' => $proker3->id,
        'tanggal_mulai_kegiatan' => '2026-08-20',
        'tanggal_selesai_kegiatan' => '2026-08-21',
    ]);

    // 1. Array of multiple units: TK and SD
    $summary = EvaluasiKuartalHelper::getSummaryMetrics('Q1', [$org1->id, $org2->id], $tp->id);
    expect($summary['total_events'])->toBe(2);

    // 2. Empty array = All units
    $summaryAll = EvaluasiKuartalHelper::getSummaryMetrics('Q1', [], $tp->id);
    expect($summaryAll['total_events'])->toBe(3);

    // 3. Rekap per unit with multi-select
    $rekapMulti = EvaluasiKuartalHelper::getRekapPerUnit('Q1', $tp->id, [$org1->id, $org3->id]);
    expect(array_keys($rekapMulti))->toEqualCanonicalizing([$org1->id, $org3->id]);

    // 4. Drilldown with multi-select
    $drill = EvaluasiKuartalHelper::getDrillDownData('proposal', 'all', 'Q1', [$org2->id], $tp->id);
    expect($drill['items'])->toHaveCount(1);
    expect($drill['items'][0]['nama_kegiatan'])->toBe('Event SD');

    // 5. Excel export with multi-select
    $excelPath = EvaluasiKuartalHelper::generateExcelFile('Q1', [$org1->id, $org2->id], $tp->id);
    expect(file_exists($excelPath))->toBeTrue();
    @unlink($excelPath);
});

it('calculates output pillar with % deleted, % unattached LPJ outputs, and % hybrid attendance', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
    ]);

    $org = Organization::create(['nama_organization' => 'Unit SMA', 'is_active' => true, 'is_tampilkan' => true]);
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker SMA Output', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);

    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Output Kunci & Peserta',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-08-01',
        'tanggal_selesai_kegiatan' => '2026-08-02',
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-08-01',
        'tanggal_selesai' => '2026-08-02',
        'lpj_submitted_at' => '2026-08-10 10:00:00',
    ]);

    // 1. Output kunci di perencanaan: 2 aktif
    KegiatanOutputKunci::create([
        'id_tgl_event' => $event->id,
        'output_kunci' => 'Sertifikat Pelatihan',
        'target' => '50 Lembar',
    ]);
    KegiatanOutputKunci::create([
        'id_tgl_event' => $event->id,
        'output_kunci' => 'Modul Panduan',
        'target' => '1 Buku',
    ]);

    // 1 output dihapus di activity_log
    DB::table('activity_log')->insert([
        'subject_type' => KegiatanOutputKunci::class,
        'event' => 'deleted',
        'properties' => json_encode(['old' => ['id_tgl_event' => $event->id, 'output_kunci' => 'Spanduk Kegiatan']]),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // 2. Output pada frekuensi LPJ: 1 dengan attachment, 1 tanpa attachment (50% unattached)
    OutputKunciFrekuensiKegiatan::create([
        'id_tgl_frekuensi' => $freq->id,
        'output_kunci' => 'Sertifikat Pelatihan',
        'attachment' => 'output-kunci-attachments/sertif.pdf',
    ]);
    OutputKunciFrekuensiKegiatan::create([
        'id_tgl_frekuensi' => $freq->id,
        'output_kunci' => 'Modul Panduan',
        'attachment' => null, // unattached
    ]);

    // 3. Kehadiran peserta: 10 peserta, 8 hadir (80%)
    for ($i = 1; $i <= 10; $i++) {
        RincianPesertaEventFrekuensi::create([
            'id_tgl_frekuensi' => $freq->id,
            'nama_peserta' => "Peserta {$i}",
            'kehadiran' => $i <= 8,
        ]);
    }

    // 4. Event 2: Belum submit pelaksanaan (tidak boleh dihitung pada scorecard output)
    $eventUnsubmitted = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Belum Submit Pelaksanaan',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-08-15',
        'tanggal_selesai_kegiatan' => '2026-08-16',
    ]);
    $freqUnsubmitted = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventUnsubmitted->id,
        'tanggal_mulai' => '2026-08-15',
        'tanggal_selesai' => '2026-08-16',
        'pelaksanaan_submitted_at' => null,
        'lpj_submitted_at' => null,
    ]);
    for ($i = 1; $i <= 20; $i++) {
        RincianPesertaEventFrekuensi::create([
            'id_tgl_frekuensi' => $freqUnsubmitted->id,
            'nama_peserta' => "Peserta Unsubmitted {$i}",
            'kehadiran' => true,
        ]);
    }
    OutputKunciFrekuensiKegiatan::create([
        'id_tgl_frekuensi' => $freqUnsubmitted->id,
        'output_kunci' => 'Draft Output Unsubmitted',
        'attachment' => null,
    ]);

    $summary = EvaluasiKuartalHelper::getSummaryMetrics('Q1', null, $tp->id);

    // Verifikasi 3 metrik output HANYA menghitung event yang sudah submit pelaksanaan
    expect($summary['outputs']['submitted_events_count'])->toBe(1);
    expect($summary['outputs']['pct_kehadiran'])->toBe(80.0);
    expect($summary['outputs']['total_hadir_peserta'])->toBe(8); // Peserta dari event unsubmitted (20) diabaikan
    expect($summary['outputs']['total_target_peserta'])->toBe(10); // Target dari event unsubmitted diabaikan

    expect($summary['outputs']['pct_unattached'])->toBe(50.0);
    expect($summary['outputs']['unattached_outputs'])->toBe(1); // Output unattached dari event unsubmitted diabaikan
    expect($summary['outputs']['total_lpj_outputs'])->toBe(2);

    // Total registered = 2 active + 1 deleted = 3. 1 deleted / 3 = 33.3%
    expect($summary['outputs']['deleted_count'])->toBe(1);
    expect($summary['outputs']['pct_deleted'])->toBe(33.3);
    expect($summary['outputs']['deleted_items'])->toHaveCount(1);
    expect($summary['outputs']['deleted_items'][0]['nama_output'])->toBe('Spanduk Kegiatan');
    expect($summary['outputs']['deleted_items_summary'])->toHaveCount(1);
    expect($summary['outputs']['deleted_items_summary'][0]['nama_output'])->toBe('Spanduk Kegiatan');

    // Drilldown
    $drill = EvaluasiKuartalHelper::getDrillDownData('output', 'all', 'Q1', null, $tp->id);
    expect($drill['title'])->toContain('Audit Capaian Program Berbasis Output');
    expect($drill['source_info']['rumus'])->toContain('Submit Pelaksanaan');
    expect($drill['stats']['Event Submit Pelaksanaan'])->toBe('1 Event');
    expect($drill['filter_tabs'])->toHaveKeys(['all', 'tanpa_dokumen', 'kehadiran', 'dihapus']);
    expect(count($drill['items']))->toBeGreaterThanOrEqual(3);

    $deletedItem = collect($drill['items'])->firstWhere('type', 'dihapus');
    expect($deletedItem)->not->toBeNull();
    expect($deletedItem['nama_item'])->toBe('Spanduk Kegiatan');

    $kehadiranItem = collect($drill['items'])->firstWhere('type', 'kehadiran');
    expect($kehadiranItem)->not->toBeNull();
    expect($kehadiranItem['action_label'])->toBe('Lihat Presensi');
    expect($kehadiranItem['url'])->toContain((string) $freq->id);
    expect($kehadiranItem['url'])->toContain('pelaksanaan?relation=kehadiran_peserta');

    // Rekap per unit
    $rekap = EvaluasiKuartalHelper::getRekapPerUnit('Q1', $tp->id);
    expect($rekap[$org->id]['output_kehadiran_pct'])->toEqual(80);
    expect($rekap[$org->id]['output_unattached'])->toBe(1);
    expect($rekap[$org->id]['output_deleted'])->toBe(1);
    expect($rekap[$org->id]['output_submitted_events'])->toBe(1);
});

it('tracks is_lpj_submitted accurately across all drilldown pillars for filtering', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
    ]);

    $org = Organization::create(['nama_organization' => 'Unit SMA', 'is_active' => true, 'is_tampilkan' => true]);
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker SMA', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);

    // Event 1: LPJ Submitted
    $evDone = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event LPJ Selesai',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-07-10',
        'tanggal_selesai_kegiatan' => '2026-07-12',
    ]);
    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evDone->id,
        'tanggal_mulai' => '2026-07-10',
        'tanggal_selesai' => '2026-07-12',
        'lpj_submitted_at' => '2026-07-20 10:00:00',
    ]);

    // Event 2: LPJ NOT Submitted
    $evPending = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event LPJ Belum Selesai',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-08-10',
        'tanggal_selesai_kegiatan' => '2026-08-12',
    ]);
    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evPending->id,
        'tanggal_mulai' => '2026-08-10',
        'tanggal_selesai' => '2026-08-12',
        'lpj_submitted_at' => null,
    ]);

    $drillProposal = EvaluasiKuartalHelper::getDrillDownData('proposal', 'all', 'Q1', null, $tp->id);
    $itemDone = collect($drillProposal['items'])->firstWhere('nama_kegiatan', 'Event LPJ Selesai');
    $itemPending = collect($drillProposal['items'])->firstWhere('nama_kegiatan', 'Event LPJ Belum Selesai');

    expect($itemDone)->not->toBeNull();
    expect($itemPending)->not->toBeNull();
    expect($itemDone['is_lpj_submitted'])->toBeTrue();
    expect($itemPending['is_lpj_submitted'])->toBeFalse();
});

it('only evaluates finished events with submitted or approved pencairan (or submitted LPJ) for LPJ pillar', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
    ]);

    $org = Organization::create(['nama_organization' => 'Unit SMA', 'is_active' => true, 'is_tampilkan' => true]);
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker SMA LPJ', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);

    // 1. Event Approved Pencairan, Belum LPJ & Overdue (> 30 hari)
    $evApproved = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Pencairan Approved',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-07-05',
        'tanggal_selesai_kegiatan' => '2026-07-06',
    ]);
    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evApproved->id,
        'tanggal_mulai' => '2026-07-05',
        'tanggal_selesai' => '2026-07-06',
        'lpj_submitted_at' => null,
    ]);
    \App\Models\PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evApproved->id,
        'total_pencairan' => 5000000,
        'status_approval' => \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
    ]);

    // 2. Event Submitted Pencairan (Diajukan ke Finance), Belum LPJ & Overdue (> 30 hari)
    $evSubmitted = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Pencairan Submitted',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-07-10',
        'tanggal_selesai_kegiatan' => '2026-07-11',
    ]);
    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evSubmitted->id,
        'tanggal_mulai' => '2026-07-10',
        'tanggal_selesai' => '2026-07-11',
        'lpj_submitted_at' => null,
    ]);
    \App\Models\PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evSubmitted->id,
        'total_pencairan' => 2000000,
        'status_approval' => \App\Enums\StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE->value,
    ]);

    // 3. Event Draft Pencairan Saja (PENDING) - TIDAK boleh ditagih LPJ
    $evDraft = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Pencairan Draft',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-07-15',
        'tanggal_selesai_kegiatan' => '2026-07-16',
    ]);
    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evDraft->id,
        'tanggal_mulai' => '2026-07-15',
        'tanggal_selesai' => '2026-07-16',
        'lpj_submitted_at' => null,
    ]);
    \App\Models\PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evDraft->id,
        'total_pencairan' => 1500000,
        'status_approval' => \App\Enums\StatusApprovalPencairanAnggaran::PENDING->value,
    ]);

    // 4. Event Pencairan Ditolak (DIREJECT_FINANCE) - TIDAK boleh ditagih LPJ
    $evRejected = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Pencairan Ditolak',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-07-20',
        'tanggal_selesai_kegiatan' => '2026-07-21',
    ]);
    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evRejected->id,
        'tanggal_mulai' => '2026-07-20',
        'tanggal_selesai' => '2026-07-21',
        'lpj_submitted_at' => null,
    ]);
    \App\Models\PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evRejected->id,
        'total_pencairan' => 3000000,
        'status_approval' => \App\Enums\StatusApprovalPencairanAnggaran::DIREJECT_FINANCE->value,
    ]);

    // 5. Event Non-Anggaran / Tanpa Pencairan sama sekali - TIDAK boleh ditagih LPJ
    $evNoBudget = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Rutin Non Biaya',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-07-25',
        'tanggal_selesai_kegiatan' => '2026-07-26',
    ]);
    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evNoBudget->id,
        'tanggal_mulai' => '2026-07-25',
        'tanggal_selesai' => '2026-07-26',
        'lpj_submitted_at' => null,
    ]);

    // 6. Event Tanpa Pencairan tapi sudah submit LPJ on time (Pengecualian positif)
    $evNoBudgetWithLpj = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Tanpa Biaya Tetap Buat LPJ',
        'id_program_kerja' => $proker->id,
        'tanggal_mulai_kegiatan' => '2026-08-01',
        'tanggal_selesai_kegiatan' => '2026-08-02',
    ]);
    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evNoBudgetWithLpj->id,
        'tanggal_mulai' => '2026-08-01',
        'tanggal_selesai' => '2026-08-02',
        'lpj_submitted_at' => '2026-08-10 09:00:00', // On time
    ]);

    // Verifikasi getSummaryMetrics
    $summary = EvaluasiKuartalHelper::getSummaryMetrics('Q1', $org->id, $tp->id);
    expect($summary['total_events'])->toBe(6);
    // Hanya 3 event yang masuk audit LPJ (Approved, Submitted, dan NoBudgetWithLpj)
    // Draft, Rejected, dan NoBudget tanpa LPJ diabaikan!
    expect($summary['lpj']['total_ended'])->toBe(3);
    expect($summary['lpj']['overdue_unsubmitted'])->toBe(2);
    expect($summary['lpj']['submitted_on_time'])->toBe(1);
    expect($summary['lpj']['submitted_total'])->toBe(1);

    // Verifikasi getDrillDownData
    $drill = EvaluasiKuartalHelper::getDrillDownData('lpj', 'all', 'Q1', $org->id, $tp->id);
    expect($drill['items'])->toHaveCount(3);
    expect($drill['stats']['Total Event Wajib LPJ'])->toBe(3);
    expect($drill['stats']['Belum Setor (Overdue)'])->toBe(2);
    expect($drill['stats']['LPJ Tepat Waktu'])->toBe(1);

    $approvedItem = collect($drill['items'])->firstWhere('nama_kegiatan', 'Event Pencairan Approved');
    expect($approvedItem['pencairan_nominal'])->toBe('Rp 5.000.000');
    expect($approvedItem['pencairan_status_label'])->toBe('Disetujui Keuangan');
    expect($approvedItem['type'])->toBe('overdue_unsubmitted');
    expect($approvedItem['action_label'])->toBe('Lihat Pencairan');

    $submittedItem = collect($drill['items'])->firstWhere('nama_kegiatan', 'Event Pencairan Submitted');
    expect($submittedItem['pencairan_nominal'])->toBe('Rp 2.000.000');
    expect($submittedItem['pencairan_status_label'])->toBe('Diajukan ke Keuangan');
    expect($submittedItem['type'])->toBe('overdue_unsubmitted');

    $lpjOnlyItem = collect($drill['items'])->firstWhere('nama_kegiatan', 'Event Tanpa Biaya Tetap Buat LPJ');
    expect($lpjOnlyItem['pencairan_nominal'])->toBe('-');
    expect($lpjOnlyItem['pencairan_status_label'])->toBe('Tanpa Pencairan (Mandiri)');
    expect($lpjOnlyItem['type'])->toBe('on_time');
    expect($lpjOnlyItem['action_label'])->toBe('Lihat LPJ');

    // Verifikasi getRekapPerUnit
    $rekap = EvaluasiKuartalHelper::getRekapPerUnit('Q1', $tp->id, $org->id);
    expect($rekap[$org->id]['lpj_total'])->toBe(3);
    expect($rekap[$org->id]['lpj_overdue'])->toBe(2);
    expect($rekap[$org->id]['lpj_on_time'])->toBe(1);

    // Verifikasi Excel Export
    $excel = EvaluasiKuartalHelper::generateExcelFile('Q1', $org->id, $tp->id);
    expect(file_exists($excel))->toBeTrue();
    @unlink($excel);
});

it('exports comprehensive multi-sheet excel covering all 5 pillars, per-event details, filters, and formula safety', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
    ]);

    $orgSma = Organization::create(['nama_organization' => 'Unit SMA', 'is_active' => true, 'is_tampilkan' => true]);
    $orgTk = Organization::create(['nama_organization' => 'Unit TK', 'is_active' => true, 'is_tampilkan' => true]);

    $prokerSma = ProgramKerja::create(['nama_program_kerja' => 'Proker Akademik SMA', 'id_organization' => $orgSma->id, 'id_tahun_pelajaran' => $tp->id]);
    $prokerTk = ProgramKerja::create(['nama_program_kerja' => 'Proker Seni TK', 'id_organization' => $orgTk->id, 'id_tahun_pelajaran' => $tp->id]);

    $picSma = \App\Models\Employee::create(['nama' => 'Budi Santoso']);

    // Event 1 (SMA, beranggaran, formula-like name to verify literal string safety)
    $evSma = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => '=SUM(A1:A2) Olimpiade Sains SMA',
        'id_program_kerja' => $prokerSma->id,
        'id_employee' => $picSma->id,
        'tanggal_mulai_kegiatan' => '2026-07-10',
        'tanggal_selesai_kegiatan' => '2026-07-11',
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $prokerSma->id,
        'id_tanggal_pelaksanaan_kegiatan' => $evSma->id,
        'stamp_diajukan_ke_kepala_unit' => '2026-06-20 09:00:00',
    ]);
    \App\Models\UpdateAnggaranProgramKerja::create([
        'id_tgl_event' => $evSma->id,
        'harga_satuan' => 1000000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'total_budget_line' => 1000000,
    ]);
    \App\Models\AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evSma->id,
        'harga_satuan' => 1250000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'total_budget_line' => 1250000,
    ]);

    $freqSma = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evSma->id,
        'tanggal_mulai' => '2026-07-10',
        'tanggal_selesai' => '2026-07-11',
        'pelaksanaan_submitted_at' => '2026-07-12 10:00:00',
        'lpj_submitted_at' => '2026-07-20 14:00:00',
    ]);
    OutputKunciFrekuensiKegiatan::create([
        'id_tgl_frekuensi' => $freqSma->id,
        'output_kunci' => 'Laporan Hasil Lomba',
        'target' => '1 Dokumen',
        'attachment' => null,
    ]);
    RincianPesertaEventFrekuensi::create([
        'id_tgl_frekuensi' => $freqSma->id,
        'nama_peserta' => 'Siswa A',
        'kehadiran' => true,
    ]);
    LinimasaProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evSma->id,
        'kegiatan' => 'Persiapan Soal Olimpiade',
        'rencana_selesai' => '2026-07-05',
        'aktual_selesai' => '2026-07-04 10:00:00',
        'status' => 1,
    ]);
    \App\Models\PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evSma->id,
        'total_pencairan' => 900000,
        'status_approval' => \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
    ]);

    // Event 2 (SMA, non-anggaran Rp 0 - harus tersaring saat budgetedOnly = true)
    TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Rapat Internal Non Biaya',
        'id_program_kerja' => $prokerSma->id,
        'tanggal_mulai_kegiatan' => '2026-08-05',
        'tanggal_selesai_kegiatan' => '2026-08-05',
    ]);

    // Event 3 (TK, beranggaran - harus tersaring saat orgId = [$orgSma->id])
    $evTk = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Pentas Seni TK',
        'id_program_kerja' => $prokerTk->id,
        'tanggal_mulai_kegiatan' => '2026-08-12',
        'tanggal_selesai_kegiatan' => '2026-08-12',
    ]);
    \App\Models\AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evTk->id,
        'harga_satuan' => 500000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'total_budget_line' => 500000,
    ]);

    // Generate filtered multi-sheet export: Unit SMA only, budgetedOnly = true
    $filePath = EvaluasiKuartalHelper::generateExcelFile('Q1', [$orgSma->id], $tp->id, null, true);
    expect(file_exists($filePath))->toBeTrue();

    $workbook = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    $expectedSheets = [
        'Rekapitulasi Per Unit',
        'Ringkasan KPI 5 Pilar',
        'Detail Per Event',
        'Detail Proposal',
        'Detail Anggaran',
        'Detail Output & Partisipasi',
        'Detail Linimasa',
        'Detail LPJ (H+30)',
    ];
    expect($workbook->getSheetNames())->toBe($expectedSheets);

    // 1. Rekapitulasi Per Unit + Total Row + Filter Metadata
    $rekapSheet = $workbook->getSheetByName('Rekapitulasi Per Unit');
    expect($rekapSheet->getCell('A2')->getValue())->toContain('Unit SMA')->toContain('Hanya Event Beranggaran');
    expect((int) $rekapSheet->getCell('C6')->getValue())->toBe(1);
    expect((int) $rekapSheet->getCell('J6')->getValue())->toBe(1);
    expect($rekapSheet->getCell('B7')->getValue())->toBe('TOTAL / AGREGAT KESELURUHAN');

    // 2. Ringkasan KPI 5 Pilar
    $kpiSheet = $workbook->getSheetByName('Ringkasan KPI 5 Pilar');
    expect((int) $kpiSheet->getCell('C5')->getValue())->toBe(1); // Total Event Terdaftar

    // 3. Detail Per Event (hanya memuat Olimpiade Sains SMA; tidak bocor Non Biaya / Pentas Seni TK)
    $eventSheet = $workbook->getSheetByName('Detail Per Event');
    $nameCell = $eventSheet->getCell('D5');
    expect($nameCell->getValue())->toBe('=SUM(A1:A2) Olimpiade Sains SMA');
    expect($nameCell->getDataType())->toBe(\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    expect($eventSheet->getCell('E5')->getValue())->toBe('Budi Santoso'); // PIC Event
    expect((float) $eventSheet->getCell('K5')->getValue())->toBe(1000000.0); // Pagu Desain
    expect((float) $eventSheet->getCell('L5')->getValue())->toBe(1250000.0); // Pagu Perencanaan
    expect((float) $eventSheet->getCell('M5')->getValue())->toBe(250000.0); // Selisih
    expect((float) $eventSheet->getCell('Y5')->getValue())->toBe(900000.0); // Dana Dicairkan
    expect($eventSheet->getCell('B6')->getValue())->toBe('TOTAL KESELURUHAN');
    expect($eventSheet->getCell('D6')->getValue())->toBe('1 Event');

    // 4. Detail Proposal
    $propSheet = $workbook->getSheetByName('Detail Proposal');
    expect($propSheet->getCell('D5')->getValue())->toBe('=SUM(A1:A2) Olimpiade Sains SMA');
    expect($propSheet->getCell('E5')->getValue())->toBe('Budi Santoso');
    expect((float) $propSheet->getCell('H5')->getValue())->toBe(1250000.0);
    expect($propSheet->getCell('B6')->getValue())->toBe('TOTAL KESELURUHAN');

    // 5. Detail Anggaran
    $budgetSheet = $workbook->getSheetByName('Detail Anggaran');
    expect($budgetSheet->getCell('E5')->getValue())->toBe('Budi Santoso');
    expect((float) $budgetSheet->getCell('G5')->getValue())->toBe(1000000.0);
    expect((float) $budgetSheet->getCell('H5')->getValue())->toBe(1250000.0);
    expect((float) $budgetSheet->getCell('I5')->getValue())->toBe(250000.0);
    expect((float) $budgetSheet->getCell('I6')->getValue())->toBe(250000.0);

    // 6. Detail Output & Partisipasi
    $outputSheet = $workbook->getSheetByName('Detail Output & Partisipasi');
    expect($outputSheet->getHighestRow())->toBeGreaterThanOrEqual(6); // header + min 2 rows (presensi + output)
    expect($outputSheet->getCell('E5')->getValue())->toBe('Budi Santoso');
    $outputTexts = [];
    for ($r = 5; $r <= $outputSheet->getHighestRow(); $r++) {
        $outputTexts[] = (string) $outputSheet->getCell("H{$r}")->getValue();
    }
    expect($outputTexts)->toContain('Laporan Hasil Lomba');

    // 7. Detail Linimasa
    $linimasaSheet = $workbook->getSheetByName('Detail Linimasa');
    expect($linimasaSheet->getCell('C5')->getValue())->toBe('Proker Akademik SMA');
    expect($linimasaSheet->getCell('E5')->getValue())->toBe('Budi Santoso');
    expect($linimasaSheet->getCell('F5')->getValue())->toBe('Persiapan Soal Olimpiade');

    // 8. Detail LPJ (H+30)
    $lpjSheet = $workbook->getSheetByName('Detail LPJ (H+30)');
    expect($lpjSheet->getCell('E5')->getValue())->toBe('Budi Santoso');
    expect((float) $lpjSheet->getCell('H5')->getValue())->toBe(900000.0);
    expect($lpjSheet->getCell('I5')->getValue())->toBe('Disetujui Keuangan');
    expect((float) $lpjSheet->getCell('H6')->getValue())->toBe(900000.0);

    // 9. Pastikan seluruh sheet tanpa freeze pane dan kolom No (A) rapi & ringkas (width = 6)
    foreach ($workbook->getAllSheets() as $sheet) {
        expect($sheet->getFreezePane())->toBeNull();
        if ($sheet->getTitle() !== 'Ringkasan KPI 5 Pilar') {
            expect($sheet->getColumnDimension('A')->getWidth())->toBe(6.0);
        }
    }

    // 10. Verifikasi efisiensi query single-pass (tidak ada N+1 per event/unit saat generateExcelFile)
    \Illuminate\Support\Facades\DB::flushQueryLog();
    \Illuminate\Support\Facades\DB::enableQueryLog();
    $fastPath = EvaluasiKuartalHelper::generateExcelFile('Q1', null, $tp->id, null, false);
    $queryCount = count(\Illuminate\Support\Facades\DB::getQueryLog());
    \Illuminate\Support\Facades\DB::disableQueryLog();
    expect($queryCount)->toBeLessThanOrEqual(25);

    @unlink($fastPath);
    @unlink($filePath);
});

