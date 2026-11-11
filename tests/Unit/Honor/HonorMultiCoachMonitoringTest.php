<?php

use App\Models\Ekstrakurikuler;
use App\Models\Employee;
use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorEkskur;
use App\Models\MasterFeeBinaPrestasiAkademik;
use App\Models\MasterFeeBinaPrestasiNonAkademik;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Enums\StatusApprovalProposal;
use App\Services\Ekskur\EkskurHonorImporter;
use App\Services\BinaPrestasi\BinaPrestasiAkademikHonorImporter;
use App\Services\BinaPrestasi\BinaPrestasiNonAkademikHonorImporter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('pengajuan_honors');
    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::dropIfExists('rincian_honor');
    Schema::dropIfExists('catatan_rincian_honor');
    Schema::dropIfExists('activity_log');
    Schema::dropIfExists('honor');
    Schema::dropIfExists('honor_bina_prestasi_akademik');
    Schema::dropIfExists('honor_bina_prestasi_non_akademik');
    Schema::dropIfExists('master_fee_bina_prestasi_akademik');
    Schema::dropIfExists('master_fee_bina_prestasi_non_akademik');
    Schema::dropIfExists('ekstrakurikulers');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('tahun_pelajaran');
    Schema::dropIfExists('siswas');
    Schema::dropIfExists('kelas');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('fee_transports');

    Schema::create('siswas', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('kelas', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('sasaran_peserta_program_kerja', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('anggaran_program_kerja', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_pelaksanaan')->nullable();
        $table->decimal('total_budget_line', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('rekap_honor_per_orangs', function ($table) {
        $table->id();
        $table->integer('bulan');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('nama')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->decimal('total_honor', 15, 2)->default(0);
        $table->decimal('dibayarkan', 15, 2)->default(0);
        $table->date('tanggal_dibayarkan')->nullable();
        $table->text('catatan')->nullable();
        $table->timestamps();
    });

    Schema::create('rincian_honor', function ($table) {
        $table->id();
        $table->integer('bulan');
        $table->string('kegiatan')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->date('tanggal')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->decimal('jumlah_honor', 15, 2)->default(0);
        $table->text('keterangan')->nullable();
        $table->string('bukti')->nullable();
        $table->timestamps();
    });

    Schema::create('catatan_rincian_honor', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_rincian_honor');
        $table->text('catatan');
        $table->unsignedBigInteger('created_by')->nullable();
        $table->timestamps();
    });

    Schema::create('activity_log', function ($table) {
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

    Schema::create('outcome', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('tahun_pelajaran', function ($table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->date('tanggal_mulai');
        $table->date('tanggal_selesai');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('organization', function ($table) {
        $table->id();
        $table->string('nama_organization');
        $table->decimal('anggaran_awal', 15, 2)->default(0);
        $table->decimal('anggaran_organization', 15, 2)->default(0);
        $table->integer('jumlah_siswa')->default(0);
        $table->decimal('anggaran_per_siswa', 15, 2)->default(0);
        $table->decimal('anggaran_event_peserta_didik', 15, 2)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('bidang', function ($table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('employee', function ($table) {
        $table->id();
        $table->string('nama');
        $table->string('unit')->nullable();
        $table->string('employee_id')->nullable();
        $table->timestamps();
    });

    Schema::create('program_kerja', function ($table) {
        $table->id();
        $table->string('nama_program_kerja');
        $table->string('kode_program_kerja')->nullable();
        $table->string('status_input_project')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->unsignedBigInteger('id_bidang')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('ekstrakurikulers', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->string('ekskur_api_id')->nullable();
        $table->string('nama_ekskul');
        $table->decimal('fee_pertemuan', 15, 2)->default(150000.0);
        $table->decimal('fee_alternate', 18, 5)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('master_fee_bina_prestasi_akademik', function ($table) {
        $table->id();
        $table->string('bp_id');
        $table->string('unit_id');
        $table->string('nama_kegiatan');
        $table->decimal('fee_pertemuan', 15, 2)->default(200000.0);
        $table->decimal('fee_alternate', 18, 5)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('master_fee_bina_prestasi_non_akademik', function ($table) {
        $table->id();
        $table->string('bpn_id');
        $table->string('unit_id');
        $table->string('nama_kegiatan');
        $table->decimal('fee_pertemuan', 15, 2)->default(175000.0);
        $table->decimal('fee_alternate', 18, 5)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('honor', function ($table) {
        $table->id();
        $table->string('bulan');
        $table->string('ekstrakurikuler');
        $table->string('nama_program_api')->nullable();
        $table->string('guru_pendukung_api')->nullable();
        $table->date('tanggal_pertemuan');
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('unit')->nullable();
        $table->decimal('fee', 15, 2);
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('monitoring_id')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->string('link_absensi')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('honor_bina_prestasi_akademik', function ($table) {
        $table->id();
        $table->string('monitoring_id')->nullable();
        $table->string('bp_id');
        $table->string('bp_kelas_id')->nullable();
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->string('nama_kegiatan');
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan');
        $table->string('bulan');
        $table->decimal('fee', 15, 2);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('honor_bina_prestasi_non_akademik', function ($table) {
        $table->id();
        $table->string('monitoring_id')->nullable();
        $table->string('bpn_id');
        $table->string('bpn_kelas_id')->nullable();
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->string('nama_kegiatan');
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan');
        $table->string('bulan');
        $table->decimal('fee', 15, 2);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function ($table) {
        $table->boolean('is_alternate')->nullable();
        $table->id();
        $table->unsignedBigInteger('honorable_id');
        $table->string('honorable_type');
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(false);
        $table->decimal('total_amount', 15, 2)->default(0);
        $table->integer('status_approval')->default(0);
        $table->dateTime('submitted_at')->nullable();
        $table->dateTime('approved_at')->nullable();
        $table->dateTime('rejected_at')->nullable();
        $table->dateTime('approved_ku_at')->nullable();
        $table->integer('tahun')->nullable();
        $table->text('catatan')->nullable();
        $table->string('source')->nullable();
        $table->date('tanggal')->nullable();
        $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
        $table->timestamps();
    });

    TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2027-06-30',
        'is_active' => true,
    ]);
});

test('EkskurHonorImporter imports multiple coaches with same monitoring_id as separate records without overwriting', function () {
    $org = Organization::create(['nama_organization' => 'SMA', 'is_active' => true]);
    $tp = TahunPelajaran::first();
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Basket SMA',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    Ekstrakurikuler::create([
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'ekskur_api_id' => 'ekskul-basket-1',
        'nama_ekskul' => 'Basket',
        'fee_pertemuan' => 150000.0,
        'is_active' => true,
    ]);

    // 1 Monitoring ID (mon-session-100) shared by 2 coaches: Coach Anton & Coach Budi
    Http::fake([
        '*/laporan-kehadiran-pelatih*' => Http::response([
            'data' => [
                [
                    'ekskul_id' => 'ekskul-basket-1',
                    'ekstrakurikuler' => 'Basket',
                    'guru_aktor_pendukung' => 'Coach Anton',
                    'unit' => 'SMA',
                    'pelatih' => ['id' => 'PEL-ANTON', 'transport' => true],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-session-100',
                            'tanggal' => '2026-08-10',
                            'approval_status' => 'approved',
                            'approved_kepala_unit_at' => '2026-08-10 10:00:00',
                        ],
                    ],
                ],
                [
                    'ekskul_id' => 'ekskul-basket-1',
                    'ekstrakurikuler' => 'Basket',
                    'guru_aktor_pendukung' => 'Coach Budi',
                    'unit' => 'SMA',
                    'pelatih' => ['id' => 'PEL-BUDI', 'transport' => true],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-session-100',
                            'tanggal' => '2026-08-10',
                            'approval_status' => 'approved',
                            'approved_kepala_unit_at' => '2026-08-10 10:00:00',
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $count = EkskurHonorImporter::import(['bulan' => 8, 'tahun' => 2026]);

    expect($count)->toBe(2);
    expect(HonorEkskur::count())->toBe(2);

    $anton = HonorEkskur::where('pelatih_id', 'PEL-ANTON')->first();
    $budi = HonorEkskur::where('pelatih_id', 'PEL-BUDI')->first();

    expect($anton)->not->toBeNull()
        ->and($anton->monitoring_id)->toBe('mon-session-100')
        ->and($anton->guru_pendukung_api)->toBe('COACH ANTON')
        ->and($budi)->not->toBeNull()
        ->and($budi->monitoring_id)->toBe('mon-session-100')
        ->and($budi->guru_pendukung_api)->toBe('COACH BUDI');

    // Simulate Finance approving Coach Anton
    $anton->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'approved_at' => now(),
    ]);

    // Re-import the exact same payload
    $countReimport = EkskurHonorImporter::import(['bulan' => 8, 'tahun' => 2026]);

    // Coach Anton should be protected (still DIAPPROVE_FINANCE) and Coach Budi should still be DIAPPROVE_KEPALA_UNIT
    $antonAfter = HonorEkskur::where('pelatih_id', 'PEL-ANTON')->first();
    $budiAfter = HonorEkskur::where('pelatih_id', 'PEL-BUDI')->first();

    expect($antonAfter->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($budiAfter->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
});

test('BinaPrestasiAkademikHonorImporter imports multiple coaches with same monitoring_id as separate records', function () {
    $org = Organization::create(['nama_organization' => 'SMA', 'is_active' => true]);

    MasterFeeBinaPrestasiAkademik::create([
        'bp_id' => 'bp-math-1',
        'unit_id' => '1',
        'nama_kegiatan' => 'Olimpiade Matematika',
        'fee_pertemuan' => 200000.0,
        'is_active' => true,
    ]);

    Http::fake([
        '*/ws1/units' => Http::response(['data' => [['id' => '1', 'name' => 'SMA']]], 200),
        '*/laporan-kehadiran-pelatih-bp*' => Http::response([
            'data' => [
                [
                    'bp_id' => 'bp-math-1',
                    'unit' => ['id' => '1', 'nama' => 'SMA'],
                    'guru_aktor_pendukung' => 'Dr. Robert',
                    'pelatih' => ['id' => 'PEL-ROBERT', 'transport' => true],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-bp-math-500',
                            'tanggal' => '2026-08-15',
                            'approval_status' => 'approved',
                            'approved_kepala_unit_at' => '2026-08-15 10:00:00',
                        ],
                    ],
                ],
                [
                    'bp_id' => 'bp-math-1',
                    'unit' => ['id' => '1', 'nama' => 'SMA'],
                    'guru_aktor_pendukung' => 'Dr. Jessica',
                    'pelatih' => ['id' => 'PEL-JESSICA', 'transport' => true],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-bp-math-500',
                            'tanggal' => '2026-08-15',
                            'approval_status' => 'approved',
                            'approved_kepala_unit_at' => '2026-08-15 10:00:00',
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $count = BinaPrestasiAkademikHonorImporter::import(['bulan' => 8, 'tahun' => 2026]);

    expect($count)->toBe(2);
    expect(HonorBinaPrestasiAkademik::count())->toBe(2);

    $robert = HonorBinaPrestasiAkademik::where('pelatih_id', 'PEL-ROBERT')->first();
    $jessica = HonorBinaPrestasiAkademik::where('pelatih_id', 'PEL-JESSICA')->first();

    expect($robert)->not->toBeNull()
        ->and($robert->monitoring_id)->toBe('mon-bp-math-500')
        ->and($robert->nama_pelatih)->toBe('DR. ROBERT')
        ->and($jessica)->not->toBeNull()
        ->and($jessica->monitoring_id)->toBe('mon-bp-math-500')
        ->and($jessica->nama_pelatih)->toBe('DR. JESSICA');
});

test('BinaPrestasiNonAkademikHonorImporter imports multiple coaches with same monitoring_id as separate records', function () {
    $org = Organization::create(['nama_organization' => 'SMA', 'is_active' => true]);

    MasterFeeBinaPrestasiNonAkademik::create([
        'bpn_id' => 'bpn-band-1',
        'unit_id' => '1',
        'nama_kegiatan' => 'Band SMA',
        'fee_pertemuan' => 175000.0,
        'is_active' => true,
    ]);

    Http::fake([
        '*/ws1/units' => Http::response(['data' => [['id' => '1', 'name' => 'SMA']]], 200),
        '*/laporan-kehadiran-pelatih-bpn*' => Http::response([
            'data' => [
                [
                    'bpn_id' => 'bpn-band-1',
                    'unit' => ['id' => '1', 'nama' => 'SMA'],
                    'guru_aktor_pendukung' => 'Coach Guitar',
                    'pelatih' => ['id' => 'PEL-GUITAR', 'transport' => true],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-bpn-band-700',
                            'tanggal' => '2026-08-20',
                            'approval_status' => 'approved',
                            'approved_kepala_unit_at' => '2026-08-20 10:00:00',
                        ],
                    ],
                ],
                [
                    'bpn_id' => 'bpn-band-1',
                    'unit' => ['id' => '1', 'nama' => 'SMA'],
                    'guru_aktor_pendukung' => 'Coach Drum',
                    'pelatih' => ['id' => 'PEL-DRUM', 'transport' => true],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-bpn-band-700',
                            'tanggal' => '2026-08-20',
                            'approval_status' => 'approved',
                            'approved_kepala_unit_at' => '2026-08-20 10:00:00',
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $count = BinaPrestasiNonAkademikHonorImporter::import(['bulan' => 8, 'tahun' => 2026]);

    expect($count)->toBe(2);
    expect(HonorBinaPrestasiNonAkademik::count())->toBe(2);

    $guitar = HonorBinaPrestasiNonAkademik::where('pelatih_id', 'PEL-GUITAR')->first();
    $drum = HonorBinaPrestasiNonAkademik::where('pelatih_id', 'PEL-DRUM')->first();

    expect($guitar)->not->toBeNull()
        ->and($guitar->monitoring_id)->toBe('mon-bpn-band-700')
        ->and($guitar->nama_pelatih)->toBe('COACH GUITAR')
        ->and($drum)->not->toBeNull()
        ->and($drum->monitoring_id)->toBe('mon-bpn-band-700')
        ->and($drum->nama_pelatih)->toBe('COACH DRUM');
});

test('imports alternate fee per coach and keeps finance-approved honor unchanged', function (string $module) {
    $org = Organization::create(['nama_organization' => 'SMA', 'is_active' => true]);
    Http::fake(['*/ws1/units' => Http::response(['data' => [['id' => '1', 'name' => 'SMA']]], 200)]);

    if ($module === 'ekskur') {
        $proker = ProgramKerja::create([
            'nama_program_kerja' => 'Ekskul Basket SMA', 'id_organization' => $org->id,
            'id_tahun_pelajaran' => TahunPelajaran::first()->id,
        ]);
        Ekstrakurikuler::create([
            'id_organization' => $org->id, 'id_program_kerja' => $proker->id,
            'ekskur_api_id' => 'activity-alt', 'nama_ekskul' => 'Basket',
            'fee_pertemuan' => 150000, 'fee_alternate' => 75000, 'is_active' => true,
        ]);
        $base = ['ekskul_id' => 'activity-alt', 'ekstrakurikuler' => 'Basket', 'unit' => 'SMA'];
        $model = HonorEkskur::class;
        $import = fn (array $rows) => EkskurHonorImporter::import(['rows' => $rows, 'is_fix_data' => true]);
    } elseif ($module === 'akademik') {
        MasterFeeBinaPrestasiAkademik::create(['bp_id' => 'activity-alt', 'unit_id' => '1', 'nama_kegiatan' => 'Olimpiade', 'fee_pertemuan' => 150000, 'fee_alternate' => 75000, 'is_active' => true]);
        $base = ['bp_id' => 'activity-alt', 'bina_prestasi' => 'Olimpiade', 'unit' => ['id' => '1', 'nama' => 'SMA']];
        $model = HonorBinaPrestasiAkademik::class;
        $import = fn (array $rows) => BinaPrestasiAkademikHonorImporter::import(['is_fix_data' => true], $rows);
    } else {
        MasterFeeBinaPrestasiNonAkademik::create(['bpn_id' => 'activity-alt', 'unit_id' => '1', 'nama_kegiatan' => 'Band', 'fee_pertemuan' => 150000, 'fee_alternate' => 75000, 'is_active' => true]);
        $base = ['bpn_id' => 'activity-alt', 'bina_prestasi_non_akademik' => 'Band', 'unit' => ['id' => '1', 'nama' => 'SMA']];
        $model = HonorBinaPrestasiNonAkademik::class;
        $import = fn (array $rows) => BinaPrestasiNonAkademikHonorImporter::import(['is_fix_data' => true], $rows);
    }

    $detail = ['monitoring_id' => 'same-session', 'tanggal' => '2026-08-10', 'approved_kepala_unit_at' => '2026-08-10 10:00:00', 'is_alternate' => false];
    $rows = [
        $base + ['guru_aktor_pendukung' => 'Coach Alternate', 'pelatih' => ['id' => 'ALT', 'transport' => false, 'is_alternate' => true], 'detail_pertemuan' => [$detail]],
        $base + ['guru_aktor_pendukung' => 'Coach Utama', 'pelatih' => ['id' => 'MAIN', 'transport' => false, 'is_alternate' => false], 'detail_pertemuan' => [array_replace($detail, ['is_alternate' => true])]],
        $base + ['guru_aktor_pendukung' => 'Coach Lama', 'pelatih' => ['id' => 'OLD', 'transport' => false], 'detail_pertemuan' => [$detail]],
    ];
    expect($import($rows))->toBe(3);
    foreach (['ALT' => 75000.0, 'MAIN' => 150000.0, 'OLD' => 150000.0] as $coach => $expected) {
        $honor = $model::where('pelatih_id', $coach)->firstOrFail();
        expect((float) $honor->fee)->toBe($expected)
            ->and((float) $honor->pengajuanHonor->fee)->toBe($expected);
    }
    $page = new \App\Filament\Pages\Honor\ApprovalHonorKeuangan();
    $column = $page->table(\Filament\Tables\Table::make($page))->getColumn('nama_employee');
    foreach (['ALT' => [true, 'COACH ALTERNATE (pengganti)'], 'MAIN' => [false, 'COACH UTAMA'], 'OLD' => [null, 'COACH LAMA']] as $coach => [$flag, $label]) {
        $pengajuan = $model::where('pelatih_id', $coach)->firstOrFail()->pengajuanHonor->fresh();
        $column->record($pengajuan);
        expect($pengajuan->is_alternate)->toBe($flag)
            ->and($column->formatState($pengajuan->nama_employee))->toBe($label);
    }
    $approved = $model::where('pelatih_id', 'ALT')->firstOrFail();
    $approved->pengajuanHonor->update(['status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE]);
    $rows[0]['pelatih']['is_alternate'] = false;
    // Ordinary import preserves a Finance-approved record.
    if ($module === 'ekskur') {
        EkskurHonorImporter::import(['rows' => $rows]);
    } elseif ($module === 'akademik') {
        BinaPrestasiAkademikHonorImporter::import([], $rows);
    } else {
        BinaPrestasiNonAkademikHonorImporter::import([], $rows);
    }
    expect((float) $approved->fresh()->fee)->toBe(75000.0)
        ->and($approved->pengajuanHonor->fresh()->is_alternate)->toBeTrue();
    $rows[1]['pelatih']['is_alternate'] = true;
    $import($rows);
    $updated = $model::where('pelatih_id', 'MAIN')->firstOrFail();
    expect((float) $updated->fee)->toBe(75000.0)
        ->and((float) $updated->pengajuanHonor->fee)->toBe(75000.0)
        ->and($updated->pengajuanHonor->is_alternate)->toBeTrue();
    unset($rows[1]['pelatih']['is_alternate']);
    $import($rows);
    expect($updated->pengajuanHonor->fresh()->is_alternate)->toBeNull();
})->with(['ekskur', 'akademik', 'non-akademik']);

test('syncToWs2 sends clean payload without pelatih_id to WS-2 and handles deduplication', function () {
    config([
        'app.ws2_url' => 'http://localhost:4000/api',
        'app.ws2_api_key' => 'secret-ws2-key',
    ]);

    Http::fake([
        '*/ws1/laporan-kehadiran/approve*' => Http::response([
            'success' => true,
            'monitoring_id' => 'mon-session-999',
            'message' => 'Laporan disetujui',
        ], 200),
    ]);

    $org = Organization::create(['nama_organization' => 'SMA', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Basket',
        'id_organization' => $org->id,
    ]);

    $ekskur = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Basket',
        'guru_pendukung_api' => 'COACH ANTON',
        'tanggal_pertemuan' => '2026-08-10',
        'fee' => 150000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'monitoring_id' => 'mon-session-999',
        'pelatih_id' => 'PEL-ANTON',
        'api_approval_status' => 'pending',
    ]);

    // Invoke syncToWs2 via reflection or test HTTP payload
    $page = new \App\Filament\Pages\Honor\ApprovalHonorKeuangan();
    $reflection = new \ReflectionClass($page);
    $method = $reflection->getMethod('syncToWs2');
    $method->setAccessible(true);

    $method->invoke($page, 'mon-session-999', 'approve_finance', null, 'pending', $ekskur);

    Http::assertSent(function ($request) {
        $data = $request->data();
        return $request->url() === 'http://localhost:4000/api/ws1/laporan-kehadiran/approve'
            && $data['monitoring_id'] === 'mon-session-999'
            && $data['status'] === 'approve_finance'
            && $data['status_before'] === 'pending'
            && !isset($data['pelatih_id']); // Verifies pelatih_id is NOT in payload
    });
});

test('ApprovalHonorKeuangan approve action cascades to all coaches in same monitoring_id session', function () {
    config([
        'app.ws2_url' => 'http://localhost:4000/api',
        'app.ws2_api_key' => 'secret-ws2-key',
    ]);

    Http::fake([
        '*/ws1/laporan-kehadiran/approve*' => Http::response([
            'success' => true,
            'monitoring_id' => 'mon-session-shared',
            'message' => 'Laporan disetujui',
        ], 200),
    ]);

    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'SMA', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Basket',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    $anton = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Basket',
        'guru_pendukung_api' => 'COACH ANTON',
        'tanggal_pertemuan' => '2026-08-10',
        'fee' => 150000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'monitoring_id' => 'mon-session-shared',
        'pelatih_id' => 'PEL-ANTON',
        'api_approval_status' => 'pending',
    ]);
    $anton->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $budi = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Basket',
        'guru_pendukung_api' => 'COACH BUDI',
        'tanggal_pertemuan' => '2026-08-10',
        'fee' => 150000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'monitoring_id' => 'mon-session-shared',
        'pelatih_id' => 'PEL-BUDI',
        'api_approval_status' => 'pending',
    ]);
    $budi->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $page = new \App\Filament\Pages\Honor\ApprovalHonorKeuangan();
    $table = $page->table(new \Filament\Tables\Table($page));
    $approveAction = $table->getAction('approve');

    // Execute approve action on Anton's record
    $approveAction->record($anton->pengajuanHonor)->call();

    // Verify Anton is approved and linked to Rekap
    $anton->refresh();
    $budi->refresh();

    expect($anton->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($anton->pengajuanHonor->approved_at)->not->toBeNull()
        ->and($anton->pengajuanHonor->rekap_honor_per_orang_id)->not->toBeNull()
        ->and($anton->api_approval_status)->toBe('approve_finance');

    // Verify Budi was CASCADED to approve and linked to their own separate Rekap
    expect($budi->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($budi->pengajuanHonor->approved_at)->not->toBeNull()
        ->and($budi->pengajuanHonor->rekap_honor_per_orang_id)->not->toBeNull()
        ->and($budi->pengajuanHonor->rekap_honor_per_orang_id)->not->toBe($anton->pengajuanHonor->rekap_honor_per_orang_id)
        ->and($budi->api_approval_status)->toBe('approve_finance');

    // Verify WS-2 API was called exactly ONCE for mon-session-shared
    Http::assertSentCount(1);
});

test('ApprovalHonorKeuangan reject action cascades to all coaches in same monitoring_id session with reason', function () {
    config([
        'app.ws2_url' => 'http://localhost:4000/api',
        'app.ws2_api_key' => 'secret-ws2-key',
    ]);

    Http::fake([
        '*/ws1/laporan-kehadiran/approve*' => Http::response([
            'success' => true,
            'monitoring_id' => 'mon-session-reject',
            'message' => 'Laporan ditolak',
        ], 200),
    ]);

    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'SMA', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Futsal',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    $coach1 = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Futsal',
        'guru_pendukung_api' => 'COACH SATU',
        'tanggal_pertemuan' => '2026-08-12',
        'fee' => 150000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'monitoring_id' => 'mon-session-reject',
        'pelatih_id' => 'PEL-SATU',
        'api_approval_status' => 'pending',
    ]);
    $coach1->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $coach2 = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Futsal',
        'guru_pendukung_api' => 'COACH DUA',
        'tanggal_pertemuan' => '2026-08-12',
        'fee' => 150000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'monitoring_id' => 'mon-session-reject',
        'pelatih_id' => 'PEL-DUA',
        'api_approval_status' => 'pending',
    ]);
    $coach2->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $page = new \App\Filament\Pages\Honor\ApprovalHonorKeuangan();
    $table = $page->table(new \Filament\Tables\Table($page));
    $rejectAction = $table->getAction('reject');

    // Execute reject action on coach1's record with reason
    $rejectAction->record($coach1->pengajuanHonor)->call(['data' => ['catatan' => 'Foto bukti absensi buram']]);

    $coach1->refresh();
    $coach2->refresh();

    // Verify coach1 is rejected
    expect($coach1->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIREJECT_FINANCE)
        ->and($coach1->pengajuanHonor->rejected_at)->not->toBeNull()
        ->and($coach1->pengajuanHonor->catatan)->toBe('Foto bukti absensi buram')
        ->and($coach1->api_approval_status)->toBe('reject_finance')
        ->and($coach1->catatan_reject_api)->toBe('Foto bukti absensi buram');

    // Verify coach2 was CASCADED to reject with same reason
    expect($coach2->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIREJECT_FINANCE)
        ->and($coach2->pengajuanHonor->rejected_at)->not->toBeNull()
        ->and($coach2->pengajuanHonor->catatan)->toBe('Foto bukti absensi buram')
        ->and($coach2->api_approval_status)->toBe('reject_finance')
        ->and($coach2->catatan_reject_api)->toBe('Foto bukti absensi buram');

    // Verify WS-2 API was called with reject payload
    Http::assertSent(function ($request) {
        $data = $request->data();
        return $request->url() === 'http://localhost:4000/api/ws1/laporan-kehadiran/approve'
            && $data['monitoring_id'] === 'mon-session-reject'
            && $data['status'] === 'reject_finance'
            && $data['catatan_reject'] === 'Foto bukti absensi buram';
    });
});

test('ApprovalHonorKeuangan approve on Non-Ekskur only approves single record and never calls WS-2', function () {
    Http::fake();

    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'SMP', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Panitia Ujian',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);
    $tglKegiatan = \App\Models\TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
    ]);

    $emp1 = Employee::create(['nama' => 'Guru A', 'unit' => 'SMP']);
    $emp2 = Employee::create(['nama' => 'Guru B', 'unit' => 'SMP']);

    $rincian1 = \App\Models\HonorNonEkskur::create([
        'bulan' => 8,
        'kegiatan' => 'Panitia Ujian SMP',
        'id_tanggal_pelaksanaan_kegiatan' => $tglKegiatan->id,
        'id_employee' => $emp1->id,
        'tanggal' => '2026-08-15',
        'jumlah_honor' => 200000,
    ]);
    $rincian1->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $rincian2 = \App\Models\HonorNonEkskur::create([
        'bulan' => 8,
        'kegiatan' => 'Panitia Ujian SMP',
        'id_tanggal_pelaksanaan_kegiatan' => $tglKegiatan->id,
        'id_employee' => $emp2->id,
        'tanggal' => '2026-08-15',
        'jumlah_honor' => 200000,
    ]);
    $rincian2->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $page = new \App\Filament\Pages\Honor\ApprovalHonorKeuangan();
    $table = $page->table(new \Filament\Tables\Table($page));
    $approveAction = $table->getAction('approve');

    // Approve rincian1 only
    $approveAction->record($rincian1->pengajuanHonor)->call();

    $rincian1->refresh();
    $rincian2->refresh();

    // Rincian1 should be approved and linked to Rekap
    expect($rincian1->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($rincian1->pengajuanHonor->rekap_honor_per_orang_id)->not->toBeNull();

    // Rincian2 should remain pending (not cascaded)
    expect($rincian2->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
        ->and($rincian2->pengajuanHonor->rekap_honor_per_orang_id)->toBeNull();

    // Zero calls to WS-2
    Http::assertNothingSent();
});

test('ApprovalHonorKeuangan approve_selected bulk action cascades across session and deduplicates WS-2 calls', function () {
    config([
        'app.ws2_url' => 'http://localhost:4000/api',
        'app.ws2_api_key' => 'secret-ws2-key',
    ]);

    Http::fake([
        '*/ws1/laporan-kehadiran/approve*' => Http::response([
            'success' => true,
            'monitoring_id' => 'mon-bulk-1',
            'message' => 'Laporan disetujui',
        ], 200),
    ]);

    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'SMA', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Badminton',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    $badminton1 = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Badminton',
        'guru_pendukung_api' => 'PELATIH A',
        'tanggal_pertemuan' => '2026-08-20',
        'fee' => 150000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'monitoring_id' => 'mon-bulk-1',
        'pelatih_id' => 'PEL-BAD-A',
        'api_approval_status' => 'pending',
    ]);
    $badminton1->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $badminton2 = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Badminton',
        'guru_pendukung_api' => 'PELATIH B',
        'tanggal_pertemuan' => '2026-08-20',
        'fee' => 150000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'monitoring_id' => 'mon-bulk-1',
        'pelatih_id' => 'PEL-BAD-B',
        'api_approval_status' => 'pending',
    ]);
    $badminton2->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $page = new \App\Filament\Pages\Honor\ApprovalHonorKeuangan();
    $table = $page->table(new \Filament\Tables\Table($page));
    $bulkGroup = $table->getBulkAction('approve_selected');

    // Call bulk action passing only badminton1 in collection (badminton2 is unselected sibling)
    $bulkGroup->call(['records' => collect([$badminton1->pengajuanHonor])]);

    $badminton1->refresh();
    $badminton2->refresh();

    // Both should be approved
    expect($badminton1->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($badminton1->pengajuanHonor->rekap_honor_per_orang_id)->not->toBeNull()
        ->and($badminton2->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($badminton2->pengajuanHonor->rekap_honor_per_orang_id)->not->toBeNull();

    // WS-2 API called exactly ONCE for mon-bulk-1
    Http::assertSentCount(1);
});
