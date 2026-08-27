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
    Schema::dropIfExists('employee');
    Schema::dropIfExists('fee_transports');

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
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('master_fee_bina_prestasi_akademik', function ($table) {
        $table->id();
        $table->string('bp_id');
        $table->string('unit_id');
        $table->string('nama_kegiatan');
        $table->decimal('fee_pertemuan', 15, 2)->default(200000.0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('master_fee_bina_prestasi_non_akademik', function ($table) {
        $table->id();
        $table->string('bpn_id');
        $table->string('unit_id');
        $table->string('nama_kegiatan');
        $table->decimal('fee_pertemuan', 15, 2)->default(175000.0);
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
        $table->string('nama_kegiatan');
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan');
        $table->string('bulan');
        $table->decimal('fee', 15, 2);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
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
        $table->string('nama_kegiatan');
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan');
        $table->string('bulan');
        $table->decimal('fee', 15, 2);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function ($table) {
        $table->id();
        $table->unsignedBigInteger('honorable_id');
        $table->string('honorable_type');
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(false);
        $table->decimal('total_amount', 15, 2)->default(0);
        $table->string('status_approval')->default('DIAJUKAN');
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
