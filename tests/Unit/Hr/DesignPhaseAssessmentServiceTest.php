<?php

use App\Enums\StatusApproval;
use App\Enums\StatusInputProject;
use App\Models\ProgramKerja;
use App\Services\Hr\DesignPhaseAssessmentService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(Tests\TestCase::class);

beforeEach(function () {
    $tables = [
        'activity_log',
        'program_kerja_investasi',
        'anggaran_program_kerja',
        'sumber_danas',
        'aktivitas_kunci',
        'fase_program_kerja',
        'fase_aktifitas',
        'aktor',
        'peran',
        'sasaran_peserta_program_kerja',
        'tanggal_pelaksanaan_kegiatan',
        'output_outcome',
        'indikator_outcomes',
        'outcome',
        'program_kerja',
        'kepala_unit',
        'employee',
        'organization',
        'tahun_pelajaran',
    ];

    foreach ($tables as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->string('nama_organization_full')->nullable();
        $table->string('kategori')->nullable();
        $table->decimal('anggaran_awal', 15, 2)->nullable();
        $table->decimal('anggaran_organization', 15, 2)->default(0);
        $table->integer('jumlah_siswa')->default(0);
        $table->decimal('anggaran_per_siswa', 15, 2)->default(0);
        $table->decimal('anggaran_event_peserta_didik', 15, 2)->default(0);
        $table->boolean('is_active')->default(true);
        $table->date('tanggal_kunci_design_phase')->nullable();
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_employee_ws4')->nullable();
        $table->string('employee_id')->nullable();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('nama');
        $table->string('email')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('kepala_unit', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization');
        $table->unsignedBigInteger('id_employee');
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->unsignedBigInteger('id_bidang')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('kode_program_kerja')->nullable();
        $table->string('nama_program_kerja')->nullable();
        $table->text('latar_belakang_kebutuhan_isu')->nullable();
        $table->text('latar_belakang_konteks')->nullable();
        $table->date('tanggal_mulai_rentang_program')->nullable();
        $table->date('tanggal_selesai_rentang_program')->nullable();
        $table->text('kriteria_sasaran_peserta')->nullable();
        $table->unsignedBigInteger('id_tujuan_strategis')->nullable();
        $table->unsignedBigInteger('id_kategori_outcome')->nullable();
        $table->integer('status_approval')->default(0);
        $table->integer('status_input_project')->default(1);
        $table->decimal('max_anggaran', 15, 2)->default(0);
        $table->dateTime('stamps_diajukan')->nullable();
        $table->dateTime('stamps_diapprove_kepala_unit')->nullable();
        $table->dateTime('stamps_diajukan_ke_plh')->nullable();
        $table->dateTime('stamps_diapprove_plh')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->string('outcome')->nullable();
        $table->timestamps();
    });

    Schema::create('indikator_outcomes', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_outcome');
        $table->string('indikator_outcome')->nullable();
        $table->timestamps();
    });

    Schema::create('output_outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_outcome');
        $table->string('output_outcome')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->string('nama_kegiatan')->nullable();
        $table->date('tanggal_mulai_kegiatan')->nullable();
        $table->timestamps();
    });

    Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event');
        $table->integer('jumlah_peserta')->nullable();
        $table->timestamps();
    });

    Schema::create('peran', function (Blueprint $table) {
        $table->id();
        $table->string('peran');
        $table->timestamps();
    });

    Schema::create('aktor', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('id_peran');
        $table->timestamps();
    });

    Schema::create('fase_aktifitas', function (Blueprint $table) {
        $table->id();
        $table->string('fase');
        $table->timestamps();
    });

    Schema::create('fase_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_fase_aktifitas');
        $table->timestamps();
    });

    Schema::create('aktivitas_kunci', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_fase_program_kerja');
        $table->string('aktivitas_kunci')->nullable();
        $table->timestamps();
    });

    Schema::create('sumber_danas', function (Blueprint $table) {
        $table->id();
        $table->string('slug');
        $table->string('nama')->nullable();
        $table->timestamps();
    });

    Schema::create('anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_sumber_dana')->nullable();
        $table->decimal('total_budget_line', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('program_kerja_investasi', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->timestamps();
    });

    Schema::create('activity_log', function (Blueprint $table) {
        $table->id();
        $table->string('log_name')->nullable();
        $table->text('description')->nullable();
        $table->string('subject_type')->nullable();
        $table->unsignedBigInteger('subject_id')->nullable();
        $table->string('event')->nullable();
        $table->string('causer_type')->nullable();
        $table->unsignedBigInteger('causer_id')->nullable();
        $table->json('properties')->nullable();
        $table->timestamps();
    });

    // Clear static caches on ProgramKerja
    $ref = new ReflectionClass(ProgramKerja::class);
    $prop = $ref->getProperty('cachedFaseAktifitas');
    $prop->setAccessible(true);
    $prop->setValue(null, null);
});

afterEach(function () {
    $ref = new ReflectionClass(ProgramKerja::class);
    $prop = $ref->getProperty('cachedFaseAktifitas');
    $prop->setAccessible(true);
    $prop->setValue(null, null);
});

function seedCompleteProgramKerja(int $tahunId, int $orgId, int $peranPicId, int $faseId, array $overrides = []): int
{
    $pkId = DB::table('program_kerja')->insertGetId(array_merge([
        'id_tahun_pelajaran' => $tahunId,
        'id_organization' => $orgId,
        'kode_program_kerja' => 'PK-001',
        'nama_program_kerja' => 'Program Lengkap',
        'latar_belakang_kebutuhan_isu' => 'Isu',
        'latar_belakang_konteks' => 'Konteks',
        'tanggal_mulai_rentang_program' => '2026-07-01',
        'tanggal_selesai_rentang_program' => '2026-07-10',
        'kriteria_sasaran_peserta' => 'Siswa',
        'id_tujuan_strategis' => 1,
        'id_kategori_outcome' => 1,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
        'status_input_project' => StatusInputProject::Utama->value,
        'max_anggaran' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ], $overrides));

    $outcomeId = DB::table('outcome')->insertGetId([
        'id_program_kerja' => $pkId,
        'outcome' => 'Outcome 1',
    ]);
    DB::table('indikator_outcomes')->insert(['id_outcome' => $outcomeId, 'indikator_outcome' => 'Indikator 1']);
    DB::table('output_outcome')->insert(['id_outcome' => $outcomeId, 'output_outcome' => 'Output 1']);

    $eventId = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
        'id_program_kerja' => $pkId,
        'nama_kegiatan' => 'Event 1',
        'tanggal_mulai_kegiatan' => '2026-07-02',
    ]);
    DB::table('sasaran_peserta_program_kerja')->insert(['id_tgl_event' => $eventId, 'jumlah_peserta' => 50]);

    DB::table('aktor')->insert([
        'id_program_kerja' => $pkId,
        'id_employee' => 1,
        'id_peran' => $peranPicId,
    ]);

    $fasePkId = DB::table('fase_program_kerja')->insertGetId([
        'id_program_kerja' => $pkId,
        'id_fase_aktifitas' => $faseId,
    ]);
    DB::table('aktivitas_kunci')->insert([
        'id_fase_program_kerja' => $fasePkId,
        'aktivitas_kunci' => 'Aktivitas 1',
    ]);

    return $pkId;
}

it('assesses RKT Utama completeness, budget vs anggaran_awal, and submission timestamps with flexible deadline modes', function () {
    $tahunId = DB::table('tahun_pelajaran')->insertGetId([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $orgId = DB::table('organization')->insertGetId([
        'nama_organization' => 'SMA',
        'nama_organization_full' => 'SMA Santo Yakobus',
        'kategori' => 'pendidikan',
        'anggaran_awal' => 100000000,
        'anggaran_organization' => 110000000, // exceeds anggaran_awal by 10M
        'is_active' => true,
        'tanggal_kunci_design_phase' => '2026-06-15',
    ]);

    $empId = DB::table('employee')->insertGetId([
        'id_employee_ws4' => 9001,
        'employee_id' => 'EMP-9001',
        'nama' => 'Budi Kepala Unit',
        'email' => 'budi@yakobus.sch.id',
        'is_active' => true,
    ]);

    DB::table('kepala_unit')->insert([
        'id_organization' => $orgId,
        'id_employee' => $empId,
    ]);

    $peranPicId = DB::table('peran')->insertGetId(['peran' => 'PIC Project']);
    $faseId = DB::table('fase_aktifitas')->insertGetId(['fase' => 'Persiapan']);
    $bosId = DB::table('sumber_danas')->insertGetId(['slug' => 'bos', 'nama' => 'BOS']);
    $sppId = DB::table('sumber_danas')->insertGetId(['slug' => 'spp', 'nama' => 'SPP']);

    // 1. RKT Utama #1: lengkap, approved PLH, on-time for May last week (2026-05-28)
    $pk1 = seedCompleteProgramKerja($tahunId, $orgId, $peranPicId, $faseId, [
        'stamps_diajukan_ke_plh' => '2026-05-28 10:00:00',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);
    $event1 = DB::table('tanggal_pelaksanaan_kegiatan')->where('id_program_kerja', $pk1)->value('id');
    DB::table('anggaran_program_kerja')->insert([
        ['id_program_kerja' => $pk1, 'id_tanggal_pelaksanaan_kegiatan' => $event1, 'id_sumber_dana' => $sppId, 'total_budget_line' => 60000000],
        // BOS must be excluded
        ['id_program_kerja' => $pk1, 'id_tanggal_pelaksanaan_kegiatan' => $event1, 'id_sumber_dana' => $bosId, 'total_budget_line' => 90000000],
    ]);

    // 2. RKT Utama #2: belum lengkap, status DIAJUKAN_KE_PLH, timestamp via activity_log fallback on 2026-06-10 (late for May last week, on-time for design_lock_date 2026-06-15)
    $pk2 = DB::table('program_kerja')->insertGetId([
        'id_tahun_pelajaran' => $tahunId,
        'id_organization' => $orgId,
        'nama_program_kerja' => 'Program Belum Lengkap',
        'status_approval' => StatusApproval::DIAJUKAN_KE_PLH->value,
        'status_input_project' => StatusInputProject::Utama->value,
        'stamps_diajukan_ke_plh' => null,
    ]);
    $event2 = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
        'id_program_kerja' => $pk2,
        'nama_kegiatan' => 'Event 2',
        'tanggal_mulai_kegiatan' => '2026-08-01',
    ]);
    // Not DIAPPROVE_PLH -> must NOT be included in total_budget_unit_approved_plh
    DB::table('anggaran_program_kerja')->insert([
        'id_program_kerja' => $pk2,
        'id_tanggal_pelaksanaan_kegiatan' => $event2,
        'id_sumber_dana' => $sppId,
        'total_budget_line' => 50000000,
    ]);
    DB::table('activity_log')->insert([
        'log_name' => 'program_kerja',
        'description' => 'Updated status',
        'subject_type' => ProgramKerja::class,
        'subject_id' => $pk2,
        'event' => 'updated',
        'properties' => json_encode([
            'attributes' => ['Status Approval' => StatusApproval::DIAJUKAN_KE_PLH->getLabel()],
        ]),
        'created_at' => '2026-06-10 14:00:00',
        'updated_at' => '2026-06-10 14:00:00',
    ]);

    // 3. RKT Tambahan (must be ignored)
    $pkTambahan = seedCompleteProgramKerja($tahunId, $orgId, $peranPicId, $faseId, [
        'status_input_project' => StatusInputProject::Tambahan->value,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
        'stamps_diajukan_ke_plh' => '2026-05-26 08:00:00',
    ]);
    $eventTambahan = DB::table('tanggal_pelaksanaan_kegiatan')->where('id_program_kerja', $pkTambahan)->value('id');
    DB::table('anggaran_program_kerja')->insert([
        'id_program_kerja' => $pkTambahan,
        'id_tanggal_pelaksanaan_kegiatan' => $eventTambahan,
        'id_sumber_dana' => $sppId,
        'total_budget_line' => 70000000,
    ]);

    $service = app(DesignPhaseAssessmentService::class);

    // Mode 1: may_last_week
    $mayResult = $service->assess(
        tahunPelajaranId: $tahunId,
        organizationId: $orgId,
        deadlineMode: DesignPhaseAssessmentService::DEADLINE_MAY_LAST_WEEK,
    );

    $unit = $mayResult['units'][0];

    expect($unit['kepala_unit']['id_employee_ws4'])->toBe(9001)
        ->and($unit['rkt_utama']['total_rkt'])->toBe(2)
        ->and($unit['rkt_utama']['total_lengkap'])->toBe(1)
        ->and($unit['rkt_utama']['total_belum_lengkap'])->toBe(1)
        ->and($unit['rkt_utama']['persentase_lengkap'])->toBe(50.0)
        ->and($unit['rkt_utama']['semua_lengkap'])->toBeFalse()
        ->and($unit['budget_plafon']['plafon_awal'])->toBe(100000000.0)
        ->and($unit['budget_plafon']['anggaran_organization_sekarang'])->toBe(110000000.0)
        ->and($unit['budget_plafon']['persentase_perubahan_anggaran_organization'])->toBe(10.0)
        ->and($unit['budget_plafon']['anggaran_organization_melebihi_plafon_awal'])->toBeTrue()
        ->and($unit['budget_plafon']['total_budget_unit_approved_plh'])->toBe(60000000.0)
        ->and($unit['budget_plafon']['persentase_perubahan_budget_unit'])->toBe(-40.0)
        ->and($unit['budget_plafon']['budget_unit_melebihi_plafon_awal'])->toBeFalse()
        ->and($unit['pengajuan_ke_executive_director']['total_sudah_diajukan_ke_ed'])->toBe(2)
        ->and($unit['pengajuan_ke_executive_director']['total_tepat_waktu'])->toBe(1)
        ->and($unit['pengajuan_ke_executive_director']['total_terlambat'])->toBe(1)
        ->and($unit['pengajuan_ke_executive_director']['semua_tepat_waktu'])->toBeFalse()
        ->and($unit)->not->toHaveKey('projects');

    // Mode 2: design_lock_date (2026-06-15) -> both pk1 & pk2 are on time
    $lockResult = $service->assess(
        tahunPelajaranId: $tahunId,
        organizationId: $orgId,
        deadlineMode: DesignPhaseAssessmentService::DEADLINE_DESIGN_LOCK_DATE,
    );

    $unitLock = $lockResult['units'][0];
    expect($unitLock['pengajuan_ke_executive_director']['total_tepat_waktu'])->toBe(2)
        ->and($unitLock['pengajuan_ke_executive_director']['total_terlambat'])->toBe(0)
        ->and($unitLock['pengajuan_ke_executive_director']['semua_tepat_waktu'])->toBeTrue();
});

it('treats DIAPPROVE_PLH RKT Utama as complete even when post-design data fails isComplete()', function () {
    $tahunId = DB::table('tahun_pelajaran')->insertGetId([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $orgId = DB::table('organization')->insertGetId([
        'nama_organization' => 'SMP',
        'nama_organization_full' => 'SMP Santo Yakobus',
        'kategori' => 'pendidikan',
        'anggaran_awal' => 50000000,
        'anggaran_organization' => 50000000,
        'is_active' => true,
    ]);

    // DIAPPROVE_PLH with missing fields -> counted complete
    DB::table('program_kerja')->insert([
        'id_tahun_pelajaran' => $tahunId,
        'id_organization' => $orgId,
        'nama_program_kerja' => 'Approved PLH with post-design change',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
        'status_input_project' => StatusInputProject::Utama->value,
    ]);

    // PENDING with missing fields -> counted incomplete
    DB::table('program_kerja')->insert([
        'id_tahun_pelajaran' => $tahunId,
        'id_organization' => $orgId,
        'nama_program_kerja' => 'Pending incomplete',
        'status_approval' => StatusApproval::PENDING->value,
        'status_input_project' => StatusInputProject::Utama->value,
    ]);

    $result = app(DesignPhaseAssessmentService::class)->assess(
        tahunPelajaranId: $tahunId,
        organizationId: $orgId,
    );

    $unit = $result['units'][0];
    expect($unit['rkt_utama']['total_rkt'])->toBe(2)
        ->and($unit['rkt_utama']['total_lengkap'])->toBe(1)
        ->and($unit['rkt_utama']['total_belum_lengkap'])->toBe(1)
        ->and($unit['rkt_utama']['persentase_lengkap'])->toBe(50.0);
});

it('builds uniform assessment structure and returns null for unknown organization', function () {
    $tahunId = DB::table('tahun_pelajaran')->insertGetId([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $orgId = DB::table('organization')->insertGetId([
        'nama_organization' => 'SMA',
        'nama_organization_full' => 'SMA Santo Yakobus',
        'kategori' => 'pendidikan',
        'anggaran_awal' => 100000000,
        'anggaran_organization' => 100930000,
        'is_active' => true,
        'tanggal_kunci_design_phase' => '2026-05-23',
    ]);

    $programId = DB::table('program_kerja')->insertGetId([
        'id_tahun_pelajaran' => $tahunId,
        'id_organization' => $orgId,
        'nama_program_kerja' => 'Program Approved',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
        'status_input_project' => StatusInputProject::Utama->value,
        'stamps_diajukan_ke_plh' => '2026-05-20 09:00:00',
    ]);

    DB::table('anggaran_program_kerja')->insert([
        'id_program_kerja' => $programId,
        'id_tanggal_pelaksanaan_kegiatan' => 1,
        'total_budget_line' => 102240000,
    ]);

    $service = app(DesignPhaseAssessmentService::class);
    $uniform = $service->assessUniform(organization: $orgId, tahunPelajaran: $tahunId);

    expect($uniform)->not->toBeNull()
        ->and($uniform['kelengkapan']['nilai'])->toBe(100.0)
        ->and($uniform['kelengkapan']['satuan'])->toBe('Persentase')
        ->and($uniform['kelengkapan']['details'])->toBe([
            ['judul' => 'Jumlah Program Selesai 1'],
            ['judul' => 'Total Program 1'],
        ])
        ->and($uniform['waktu']['nilai'])->toBe('2026-05-20')
        ->and($uniform['waktu']['satuan'])->toBe('Selisih')
        ->and($uniform['waktu']['deadline'])->toBe('2026-05-23')
        ->and($uniform['waktu']['details'])->toBe([
            ['judul' => 'Tanggal Deadline 2026-05-23'],
            ['judul' => 'Tanggal Submit 2026-05-20'],
        ])
        ->and($uniform['ketepatan']['nilai'])->toBe(0.93)
        ->and($uniform['ketepatan']['satuan'])->toBe('Persentase')
        ->and($uniform['ketepatan']['details'])->toBe([
            ['judul' => 'Total Budget Plafon Unit Rp. 100.000.000'],
            ['judul' => 'Total Yang Di Input Rp. 100.930.000'],
            ['judul' => 'Selisih Rp. 930.000'],
        ]);

    // Also supports resolving by unit name and tahun_pelajaran string
    $uniformByName = $service->assessUniform(organization: 'sma', tahunPelajaran: '2026/2027');
    expect($uniformByName)->toBe($uniform);

    expect($service->assessUniform(organization: 999999, tahunPelajaran: $tahunId))->toBeNull();
});
