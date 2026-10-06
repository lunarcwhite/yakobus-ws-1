<?php

namespace Tests\Unit\Evaluasi;

use App\Models\ApprovalProposal;
use App\Models\KegiatanOutputKunci;
use App\Models\LinimasaProgramKerja;
use App\Models\Organization;
use App\Models\Outcome;
use App\Models\OutputOutcome;
use App\Models\ProgramKerja;
use App\Models\QuartalDate;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Evaluasi\EvaluasiKuartalHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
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

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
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

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->string('input_phase')->nullable();
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('update_anggaran_program_kerja')) {
        Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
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
    expect(filesize($filePath))->toBeGreaterThan(0);

    if (file_exists($filePath)) {
        @unlink($filePath);
    }
});
