<?php

use App\Enums\StatusApprovalProposal;
use App\Models\Employee;
use App\Models\FeeTransport;
use App\Models\HonorPendalamanMateri;
use App\Models\MasterFeePendalamanMateri;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\RekapHonorPerOrang;
use App\Services\PendalamanMateri\PendalamanMateriHonorImporter;
use App\Services\SyncMasterFeePendalamanMateriFromApi;
use App\Utils\Cache\CacheStd;
use App\Utils\Honor\RekapHonorMatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    config([
        'app.ws2_url' => 'https://ws2-test.test/api',
        'app.ws2_api_key' => 'test-ws2-key',
    ]);

    Schema::dropIfExists('pengajuan_honors');
    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::dropIfExists('honor_pendalaman_materi');
    Schema::dropIfExists('master_fee_pendalaman_materi');
    Schema::dropIfExists('honor');
    Schema::dropIfExists('honor_bina_prestasi_akademik');
    Schema::dropIfExists('honor_bina_prestasi_non_akademik');
    Schema::dropIfExists('fee_transports');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('organization');

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->string('kategori')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama');
        $table->string('unit')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('fee_transports', function (Blueprint $table) {
        $table->id();
        $table->decimal('jumlah', 15, 2)->default(60000);
        $table->timestamps();
    });

    Schema::create('honor', function (Blueprint $table) {
        $table->id();
        $table->string('pelatih_id')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->timestamps();
    });

    Schema::create('honor_bina_prestasi_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('pelatih_id')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->timestamps();
    });

    Schema::create('honor_bina_prestasi_non_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('pelatih_id')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->timestamps();
    });

    Schema::create('master_fee_pendalaman_materi', function (Blueprint $table) {
        $table->id();
        $table->string('pm_id')->index();
        $table->string('unit_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('nama_kegiatan');
        $table->decimal('fee_pertemuan', 15, 2)->default(0);
        $table->decimal('fee_alternate', 18, 5)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('honor_pendalaman_materi', function (Blueprint $table) {
        $table->id();
        $table->string('monitoring_id')->nullable()->index();
        $table->string('pm_id');
        $table->string('pm_kelas_id')->nullable();
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable()->index();
        $table->string('nama_pelatih')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->string('nama_kegiatan');
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->string('bulan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function (Blueprint $table) {
        $table->boolean('is_alternate')->nullable();
        $table->id();
        $table->morphs('honorable');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->string('source')->nullable();
        $table->integer('bulan');
        $table->integer('tahun')->nullable();
        $table->date('tanggal')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(false);
        $table->decimal('total_amount', 15, 2)->default(0);
        $table->integer('status_approval')->default(0);
        $table->text('catatan')->nullable();
        $table->timestamp('submitted_at')->nullable();
        $table->timestamp('approved_ku_at')->nullable();
        $table->timestamp('approved_at')->nullable();
        $table->timestamp('rejected_at')->nullable();
        $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
        $table->timestamps();
    });

    Schema::create('rekap_honor_per_orangs', function (Blueprint $table) {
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

    FeeTransport::create(['jumlah' => 60000]);
});

test('HonorPendalamanMateri model uppercases nama_pelatih and calculates PengajuanHonor totals', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);

    $pm = HonorPendalamanMateri::create([
        'pm_id' => 'pm-01',
        'nama_kegiatan' => 'Pendalaman Matematika',
        'nama_pelatih' => 'Budi Susanto, S.Pd',
        'fee' => 150000,
        'tanggal_pertemuan' => '2026-09-10',
        'bulan' => 9,
        'id_organization' => $org->id,
    ]);

    expect($pm->nama_pelatih)->toBe('BUDI SUSANTO, S.PD');

    $pengajuan = $pm->pengajuanHonor;
    expect($pengajuan)->not->toBeNull();

    $pengajuan->update(['transport' => true]);

    expect((float) $pengajuan->fee)->toBe(150000.0)
        ->and((float) $pengajuan->total_amount)->toBe(210000.0);
});

test('SyncMasterFeePendalamanMateriFromApi successfully fetches and upserts master fee from WS-2', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);

    Http::fake([
        'https://ws2-test.test/api/master-pm' => Http::response([
            'success' => true,
            'data' => [
                [
                    'id' => 'pm-101',
                    'nama_pm' => 'Fisika Intensif',
                    'unit' => ['id' => 'unit-sma', 'nama' => 'SMA'],
                    'is_active' => true,
                ],
                [
                    'id' => 'pm-102',
                    'nama_pm' => 'Kimia Intensif',
                    'unit' => ['id' => 'unit-sma', 'nama' => 'SMA'],
                    'is_active' => true,
                ],
            ],
        ], 200),
    ]);

    // Pre-set existing fee for pm-101 to verify it does not overwrite local fee
    MasterFeePendalamanMateri::create([
        'pm_id' => 'pm-101',
        'unit_id' => 'unit-sma',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'Fisika Intensif',
        'fee_pertemuan' => 180000,
        'fee_alternate' => 75000,
        'is_active' => true,
    ]);

    $result = SyncMasterFeePendalamanMateriFromApi::execute();

    expect($result['success'])->toBeTrue()
        ->and($result['synced'])->toBe(2);

    $fee101 = MasterFeePendalamanMateri::where('pm_id', 'pm-101')->first();
    expect((float) $fee101->fee_pertemuan)->toBe(180000.0)
        ->and((float) $fee101->fee_alternate)->toBe(75000.0);

    $fee102 = MasterFeePendalamanMateri::where('pm_id', 'pm-102')->first();
    expect($fee102)->not->toBeNull()
        ->and($fee102->nama_kegiatan)->toBe('Kimia Intensif')
        ->and((float) $fee102->fee_pertemuan)->toBe(0.0);
});

test('PendalamanMateriHonorImporter imports attendance and creates PengajuanHonor with DIAPPROVE_KEPALA_UNIT', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    $guruInternal = Employee::create(['nama' => 'JOKO TINGKIR', 'unit' => 'SMA']);

    MasterFeePendalamanMateri::create([
        'pm_id' => 'pm-201',
        'unit_id' => 'unit-sma',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'Biologi UTBK',
        'fee_pertemuan' => 175000,
        'is_active' => true,
    ]);

    Http::fake([
        'https://ws2-test.test/api/laporan-kehadiran-guru-pm*' => Http::response([
            'success' => true,
            'data' => [
                [
                    'guru_id' => 'GURU-01',
                    'guru' => [
                        'nama_guru' => 'Joko Tingkir',
                        'transport' => true,
                    ],
                    'pm_id' => 'pm-201',
                    'pm_kelas_id' => 'pmk-10',
                    'nama_kelas' => 'XII IPA 1',
                    'unit' => ['id' => 'unit-sma', 'name' => 'SMA'],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-pm-001',
                            'tanggal' => '2026-09-08',
                            'jam_mulai' => '08:00:00',
                            'jam_selesai' => '09:30:00',
                            'link_absensi' => 'https://ws2.test/absensi/pm001.jpg',
                            'approval_status' => 'approved_kepala_unit',
                            'approved_kepala_unit_at' => '2026-09-08 10:00:00',
                            'submitted_at' => '2026-09-08 09:00:00',
                        ],
                        [
                            'monitoring_id' => 'mon-pm-002',
                            'tanggal' => '2026-09-09',
                            'jam_mulai' => '08:00:00',
                            'jam_selesai' => '09:30:00',
                            'link_absensi' => 'https://ws2.test/absensi/pm002.jpg',
                            'approval_status' => 'approved_kepala_unit',
                            'approved_kepala_unit_at' => '2026-09-09 10:00:00',
                            'submitted_at' => '2026-09-09 09:00:00',
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $count = PendalamanMateriHonorImporter::import();

    expect($count)->toBe(2);

    $honors = HonorPendalamanMateri::all();
    expect($honors)->toHaveCount(2);

    $h1 = $honors->firstWhere('monitoring_id', 'mon-pm-001');
    expect($h1)->not->toBeNull()
        ->and($h1->id_employee)->toBe($guruInternal->id)
        ->and($h1->nama_pelatih)->toBe('JOKO TINGKIR')
        ->and($h1->jam_mulai)->toBe('08:00:00')
        ->and($h1->jam_selesai)->toBe('09:30:00')
        ->and($h1->waktu_pertemuan)->toBe('08:00 - 09:30')
        ->and((float) $h1->fee)->toBe(175000.0);

    $pengajuan1 = $h1->pengajuanHonor;
    expect($pengajuan1)->not->toBeNull()
        ->and($pengajuan1->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
        ->and($pengajuan1->transport)->toBeTrue()
        ->and((float) $pengajuan1->total_amount)->toBe(235000.0);
});

test('Pendalaman Materi uses the guru alternate fee including zero for every meeting', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    MasterFeePendalamanMateri::create([
        'pm_id' => 'pm-alternate', 'unit_id' => 'unit-sma', 'id_organization' => $org->id,
        'nama_kegiatan' => 'Biologi', 'fee_pertemuan' => 175000, 'fee_alternate' => 0, 'is_active' => true,
    ]);
    Http::fake(['*/ws1/units' => Http::response(['data' => []], 200)]);
    $rows = [[
        'guru_id' => 'GURU-ALT', 'guru' => ['nama_guru' => 'Joko Tingkir', 'transport' => false, 'is_alternate' => true],
        'pm_id' => 'pm-alternate', 'unit' => ['id' => 'unit-sma', 'name' => 'SMA'],
        'detail_pertemuan' => [
            ['monitoring_id' => 'pm-alt-1', 'tanggal' => '2026-09-08', 'approved_kepala_unit_at' => '2026-09-08 10:00:00', 'is_alternate' => false],
            ['monitoring_id' => 'pm-alt-2', 'tanggal' => '2026-09-09', 'approved_kepala_unit_at' => '2026-09-09 10:00:00'],
        ],
    ]];
    expect(PendalamanMateriHonorImporter::import(['is_fix_data' => true], $rows))->toBe(2);
    foreach (HonorPendalamanMateri::all() as $honor) {
        expect((float) $honor->fee)->toBe(0.0)->and((float) $honor->pengajuanHonor->fee)->toBe(0.0)
            ->and($honor->pengajuanHonor->is_alternate)->toBeTrue();
        $honor->pengajuanHonor->update(['status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE, 'transport' => false]);
    }
    $this->getJson('/api/public/pendalaman-materi/honor-pelatih?pelatih_id=GURU-ALT', ['X-API-Key' => 'test-ws2-key'])
        ->assertOk()->assertJsonPath('summary.total_records', 2)->assertJsonPath('summary.total_honor', 0);
});

test('PendalamanMateriHonorImporter enforces 1x transport per teacher per day rule', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);

    MasterFeePendalamanMateri::create([
        'pm_id' => 'pm-301',
        'unit_id' => 'unit-sma',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'Sosiologi',
        'fee_pertemuan' => 150000,
        'is_active' => true,
    ]);

    Http::fake([
        'https://ws2-test.test/api/laporan-kehadiran-guru-pm*' => Http::response([
            'success' => true,
            'data' => [
                [
                    'guru_id' => 'GURU-02',
                    'guru' => [
                        'nama_guru' => 'Siti Nurhaliza',
                        'transport' => true,
                    ],
                    'pm_id' => 'pm-301',
                    'pm_kelas_id' => 'pmk-20',
                    'nama_kelas' => 'XII IPS 1',
                    'unit' => ['id' => 'unit-sma', 'name' => 'SMA'],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-sosiologi-1',
                            'tanggal' => '2026-09-15',
                            'approval_status' => 'approved_kepala_unit',
                            'approved_kepala_unit_at' => '2026-09-15 10:00:00',
                        ],
                        [
                            'monitoring_id' => 'mon-sosiologi-2',
                            'tanggal' => '2026-09-15', // Same date as meeting 1!
                            'approval_status' => 'approved_kepala_unit',
                            'approved_kepala_unit_at' => '2026-09-15 14:00:00',
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    PendalamanMateriHonorImporter::import();

    $p1 = PengajuanHonor::whereHasMorph('honorable', [HonorPendalamanMateri::class], fn ($q) => $q->where('monitoring_id', 'mon-sosiologi-1'))->first();
    $p2 = PengajuanHonor::whereHasMorph('honorable', [HonorPendalamanMateri::class], fn ($q) => $q->where('monitoring_id', 'mon-sosiologi-2'))->first();

    expect($p1->transport)->toBeTrue()
        ->and($p2->transport)->toBeFalse()
        ->and((float) $p1->total_amount)->toBe(210000.0)
        ->and((float) $p2->total_amount)->toBe(150000.0);
});

test('RekapHonorMatcher resolves pelatih_id from HonorPendalamanMateri', function () {
    $pm = HonorPendalamanMateri::create([
        'pm_id' => 'pm-401',
        'pelatih_id' => 'GURU-EXTERNAL-99',
        'nama_pelatih' => 'ANTON PRASETYO',
        'nama_kegiatan' => 'Bahasa Inggris',
        'fee' => 200000,
        'bulan' => 9,
    ]);

    $pengajuan = $pm->pengajuanHonor;
    expect($pengajuan)->not->toBeNull();

    $pengajuan->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'transport' => false,
    ]);

    $rekap = RekapHonorMatcher::findOrCreateForPengajuan($pengajuan);

    expect($rekap)->not->toBeNull()
        ->and($rekap->pelatih_id)->toBe('GURU-EXTERNAL-99')
        ->and($rekap->nama)->toBe('ANTON PRASETYO');
});

test('PendalamanMateriHonorApiController endpoints require valid API key and return correct payload', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);

    MasterFeePendalamanMateri::create([
        'pm_id' => 'pm-rates-1',
        'unit_id' => 'unit-sma',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'Pendalaman Astronomi',
        'fee_pertemuan' => 190000,
        'is_active' => true,
    ]);

    $pm = HonorPendalamanMateri::create([
        'pm_id' => 'pm-rates-1',
        'monitoring_id' => 'mon-api-001',
        'pelatih_id' => 'GURU-ASTRO',
        'nama_pelatih' => 'PROF AHMAD',
        'nama_kegiatan' => 'Pendalaman Astronomi',
        'fee' => 190000,
        'bulan' => 9,
        'tanggal_pertemuan' => '2026-09-12',
        'id_organization' => $org->id,
    ]);

    $pm->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'transport' => true,
        'approved_at' => now(),
    ]);

    // 1. Unauthorized when missing API key
    $unauthRes = $this->getJson('/api/public/pendalaman-materi/rates');
    $unauthRes->assertStatus(401);

    // 2. Get Rates
    $ratesRes = $this->getJson('/api/public/pendalaman-materi/rates', [
        'X-API-Key' => 'test-ws2-key',
    ]);
    $ratesRes->assertStatus(200)
        ->assertJson(['success' => true])
        ->assertJsonFragment([
            'pm_id' => 'pm-rates-1',
            'pm_name' => 'Pendalaman Astronomi',
            'fee' => 190000,
        ]);

    // 3. Get Honor Pelatih
    $honorRes = $this->getJson('/api/public/pendalaman-materi/honor-pelatih?pelatih_id=GURU-ASTRO', [
        'X-API-Key' => 'test-ws2-key',
    ]);
    $honorRes->assertStatus(200)
        ->assertJson(['success' => true])
        ->assertJsonPath('summary.total_records', 1)
        ->assertJsonPath('summary.total_honor', 190000)
        ->assertJsonPath('summary.total_transport', 60000)
        ->assertJsonPath('summary.total_diterima', 250000);

    // 4. Get Gaji Pelatih
    $gajiRes = $this->getJson('/api/public/pendalaman-materi/gaji?pelatih_id=GURU-ASTRO', [
        'X-API-Key' => 'test-ws2-key',
    ]);
    $gajiRes->assertStatus(200)
        ->assertJson(['success' => true])
        ->assertJsonPath('data.0.id_guru', 'GURU-ASTRO')
        ->assertJsonPath('data.0.total_gaji', 250000);
});

test('ApprovalHonorKeuangan approve action cascades to all teachers in same monitoring_id session for Pendalaman Materi', function () {
    Http::fake([
        '*/ws1/laporan-kehadiran/approve-pm*' => Http::response([
            'success' => true,
            'monitoring_id' => 'mon-session-shared-pm',
            'message' => 'Laporan PM disetujui',
        ], 200),
    ]);

    $org = Organization::create(['nama_organization' => 'SMA']);

    $guru1 = HonorPendalamanMateri::create([
        'pm_id' => 'pm-cascade-1',
        'monitoring_id' => 'mon-session-shared-pm',
        'pelatih_id' => 'GURU-PM-01',
        'nama_pelatih' => 'GURU PERTAMA',
        'nama_kegiatan' => 'PM Matematika Bersama',
        'fee' => 160000,
        'bulan' => 9,
        'tanggal_pertemuan' => '2026-09-18',
        'id_organization' => $org->id,
        'api_approval_status' => 'pending',
    ]);
    $guru1->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $guru2 = HonorPendalamanMateri::create([
        'pm_id' => 'pm-cascade-1',
        'monitoring_id' => 'mon-session-shared-pm',
        'pelatih_id' => 'GURU-PM-02',
        'nama_pelatih' => 'GURU KEDUA',
        'nama_kegiatan' => 'PM Matematika Bersama',
        'fee' => 160000,
        'bulan' => 9,
        'tanggal_pertemuan' => '2026-09-18',
        'id_organization' => $org->id,
        'api_approval_status' => 'pending',
    ]);
    $guru2->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $page = new \App\Filament\Pages\Honor\ApprovalHonorKeuangan();
    $table = $page->table(new \Filament\Tables\Table($page));
    $approveAction = $table->getAction('approve');

    // Call approve action on guru1's PengajuanHonor
    $approveAction->record($guru1->pengajuanHonor)->call();

    // Verify both guru1 and guru2 are approved
    $guru1->refresh();
    $guru2->refresh();

    expect($guru1->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($guru1->pengajuanHonor->approved_at)->not->toBeNull()
        ->and($guru1->pengajuanHonor->rekap_honor_per_orang_id)->not->toBeNull()
        ->and($guru1->api_approval_status)->toBe('approve_finance');

    expect($guru2->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($guru2->pengajuanHonor->approved_at)->not->toBeNull()
        ->and($guru2->pengajuanHonor->rekap_honor_per_orang_id)->not->toBeNull()
        ->and($guru2->api_approval_status)->toBe('approve_finance');

    // Verify WS-2 /ws1/laporan-kehadiran/approve-pm was called exactly once
    Http::assertSent(function ($request) {
        $data = $request->data();
        return str_contains($request->url(), '/ws1/laporan-kehadiran/approve-pm')
            && $data['monitoring_id'] === 'mon-session-shared-pm'
            && $data['status'] === 'approve_finance'
            && $data['status_before'] === 'pending';
    });
});

test('ApprovalHonorKeuangan displays waktu_pertemuan in tanggal column description', function () {
    $org = Organization::create([
        'nama_organization' => 'SMA',
    ]);

    $pm = HonorPendalamanMateri::create([
        'monitoring_id' => 'mon-test-time-001',
        'pelatih_id' => 'GURU-TIME-1',
        'pm_id' => 'pm-fisika',
        'nama_pelatih' => 'PAK FISIKA',
        'nama_kegiatan' => 'Fisika Intensif',
        'tanggal_pertemuan' => '2026-08-10',
        'jam_mulai' => '13:00:00',
        'jam_selesai' => '14:30:00',
        'bulan' => 8,
        'fee' => 150000,
        'id_organization' => $org->id,
    ]);

    expect($pm->waktu_pertemuan)->toBe('13:00 - 14:30')
        ->and($pm->pengajuanHonor)->not->toBeNull()
        ->and($pm->pengajuanHonor->waktu_pertemuan)->toBe('13:00 - 14:30');

    $page = new \App\Filament\Pages\Honor\ApprovalHonorKeuangan();
    $table = $page->table(new \Filament\Tables\Table($page));
    $tanggalCol = $table->getColumn('tanggal');

    expect($tanggalCol)->not->toBeNull();

    $description = $tanggalCol->record($pm->pengajuanHonor)->getDescriptionBelow();
    expect($description)->toBe('13:00 - 14:30');

    $formatted = $tanggalCol->formatState($pm->pengajuanHonor->tanggal);
    expect($formatted)->toBe('10 Aug 2026');
});

