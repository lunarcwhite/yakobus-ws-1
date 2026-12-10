<?php

use App\Enums\StatusApprovalProposal;
use App\Models\Employee;
use App\Models\FeeTransport;
use App\Models\HonorBimbinganKhusus;
use App\Models\MasterFeeBimbinganKhusus;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Services\BimbinganKhusus\BimbinganKhususHonorImporter;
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
    Schema::dropIfExists('honor_bimbingan_khusus');
    Schema::dropIfExists('master_fee_bimbingan_khusus');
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

    Schema::create('master_fee_bimbingan_khusus', function (Blueprint $table) {
        $table->id();
        $table->string('binsus_id')->index();
        $table->string('unit_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('nama_kegiatan');
        $table->decimal('fee_pertemuan', 15, 2)->default(0);
        $table->decimal('fee_alternate', 18, 5)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('honor_bimbingan_khusus', function (Blueprint $table) {
        $table->id();
        $table->string('monitoring_id')->nullable()->index();
        $table->string('binsus_id');
        $table->string('binsus_kelas_id')->nullable();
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

    Http::fake(['*/ws1/units' => Http::response(['data' => []], 200)]);
});

test('HonorBimbinganKhusus model uppercases nama_pelatih and calculates PengajuanHonor totals', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);

    $honor = HonorBimbinganKhusus::create([
        'binsus_id' => 'binsus-01',
        'nama_kegiatan' => 'Matematika Khusus',
        'nama_pelatih' => 'Budi Susanto, S.Pd',
        'fee' => 150000,
        'tanggal_pertemuan' => '2026-09-10',
        'bulan' => 9,
        'id_organization' => $org->id,
    ]);

    expect($honor->nama_pelatih)->toBe('BUDI SUSANTO, S.PD');

    $pengajuan = $honor->pengajuanHonor;
    expect($pengajuan)->not->toBeNull()
        ->and($pengajuan->source)->toBe('Bimbingan Khusus');

    $pengajuan->update(['transport' => true]);

    expect((float) $pengajuan->fee)->toBe(150000.0)
        ->and((float) $pengajuan->total_amount)->toBe(210000.0);
});

test('BimbinganKhususHonorImporter imports attendance and creates PengajuanHonor with DIAPPROVE_KEPALA_UNIT', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    $guruInternal = Employee::create(['nama' => 'JOKO TINGKIR', 'unit' => 'SMA']);

    MasterFeeBimbinganKhusus::create([
        'binsus_id' => 'binsus-201',
        'unit_id' => 'c8867c56-af7d-4fdd-a6ac-cc0fa081ed95',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'Matematika Khusus',
        'fee_pertemuan' => 175000,
        'is_active' => true,
    ]);

    $rows = [[
        'guru_id' => 'GURU-01',
        'guru' => [
            'nama_guru' => 'Joko Tingkir',
            'jenis' => 'Internal',
            'transport' => true,
            'is_alternate' => false,
        ],
        'binsus_id' => 'binsus-201',
        'binsus_kelas_id' => 'bk-10',
        'nama_binsus' => 'Matematika Khusus',
        'nama_kelas' => 'XII IPA 1',
        'bimbingan_khusus' => 'Matematika Khusus',
        'unit' => 'SMA',
        'link_absensi' => null,
        'detail_pertemuan' => [
            [
                'monitoring_id' => 'mon-binsus-001',
                'tanggal' => '2026-09-08',
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '09:30:00',
                'approval_status' => 'approved_kepala_unit',
                'approved_kepala_unit_at' => '2026-09-08 10:00:00',
                'submitted_at' => '2026-09-08 09:00:00',
            ],
            [
                'monitoring_id' => 'mon-binsus-002',
                'tanggal' => '2026-09-09',
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '09:30:00',
                'approval_status' => 'approved_kepala_unit',
                'approved_kepala_unit_at' => '2026-09-09 10:00:00',
                'submitted_at' => '2026-09-09 09:00:00',
            ],
        ],
    ]];

    Http::fake([
        'https://ws2-test.test/api/laporan-kehadiran-guru-binsus*' => Http::response(['success' => true, 'data' => $rows], 200),
    ]);

    $count = BimbinganKhususHonorImporter::import();

    expect($count)->toBe(2);

    $honors = HonorBimbinganKhusus::all();
    expect($honors)->toHaveCount(2);

    $h1 = $honors->firstWhere('monitoring_id', 'mon-binsus-001');
    expect($h1)->not->toBeNull()
        ->and($h1->binsus_id)->toBe('binsus-201')
        ->and($h1->binsus_kelas_id)->toBe('bk-10')
        ->and($h1->id_employee)->toBe($guruInternal->id)
        ->and($h1->nama_pelatih)->toBe('JOKO TINGKIR')
        ->and($h1->jam_mulai)->toBe('08:00:00')
        ->and($h1->jam_selesai)->toBe('09:30:00')
        ->and($h1->waktu_pertemuan)->toBe('08:00 - 09:30')
        ->and((float) $h1->fee)->toBe(175000.0);

    $pengajuan1 = $h1->pengajuanHonor;
    expect($pengajuan1)->not->toBeNull()
        ->and($pengajuan1->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
        ->and($pengajuan1->source)->toBe('Bimbingan Khusus')
        ->and($pengajuan1->transport)->toBeTrue()
        ->and((float) $pengajuan1->total_amount)->toBe(235000.0);
});

test('Bimbingan Khusus uses the guru alternate fee including zero for every meeting', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    MasterFeeBimbinganKhusus::create([
        'binsus_id' => 'binsus-alt', 'unit_id' => 'c8867c56-af7d-4fdd-a6ac-cc0fa081ed95', 'id_organization' => $org->id,
        'nama_kegiatan' => 'Biologi', 'fee_pertemuan' => 175000, 'fee_alternate' => 0, 'is_active' => true,
    ]);
    $rows = [[
        'guru_id' => 'GURU-ALT', 'guru' => ['nama_guru' => 'Joko Tingkir', 'transport' => false, 'is_alternate' => true],
        'binsus_id' => 'binsus-alt', 'bimbingan_khusus' => 'Biologi', 'unit' => 'SMA',
        'detail_pertemuan' => [
            ['monitoring_id' => 'binsus-alt-1', 'tanggal' => '2026-09-08', 'approved_kepala_unit_at' => '2026-09-08 10:00:00', 'is_alternate' => false],
            ['monitoring_id' => 'binsus-alt-2', 'tanggal' => '2026-09-09', 'approved_kepala_unit_at' => '2026-09-09 10:00:00'],
        ],
    ]];
    expect(BimbinganKhususHonorImporter::import(['is_fix_data' => true], $rows))->toBe(2);
    foreach (HonorBimbinganKhusus::all() as $honor) {
        expect((float) $honor->fee)->toBe(0.0)->and((float) $honor->pengajuanHonor->fee)->toBe(0.0)
            ->and($honor->pengajuanHonor->is_alternate)->toBeTrue();
    }
});

test('BimbinganKhususHonorImporter enforces 1x transport per teacher per day rule', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);

    MasterFeeBimbinganKhusus::create([
        'binsus_id' => 'binsus-301',
        'unit_id' => 'c8867c56-af7d-4fdd-a6ac-cc0fa081ed95',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'Sosiologi Khusus',
        'fee_pertemuan' => 150000,
        'is_active' => true,
    ]);

    $rows = [[
        'guru_id' => 'GURU-02',
        'guru' => ['nama_guru' => 'Siti Nurhaliza', 'transport' => true, 'is_alternate' => false],
        'binsus_id' => 'binsus-301',
        'binsus_kelas_id' => 'bk-20',
        'nama_kelas' => 'XII IPS 1',
        'unit' => 'SMA',
        'detail_pertemuan' => [
            [
                'monitoring_id' => 'mon-sosiologi-1',
                'tanggal' => '2026-09-15',
                'approval_status' => 'approved_kepala_unit',
                'approved_kepala_unit_at' => '2026-09-15 10:00:00',
            ],
            [
                'monitoring_id' => 'mon-sosiologi-2',
                'tanggal' => '2026-09-15',
                'approval_status' => 'approved_kepala_unit',
                'approved_kepala_unit_at' => '2026-09-15 14:00:00',
            ],
        ],
    ]];

    BimbinganKhususHonorImporter::import([], $rows);

    $p1 = PengajuanHonor::whereHasMorph('honorable', [HonorBimbinganKhusus::class], fn ($q) => $q->where('monitoring_id', 'mon-sosiologi-1'))->first();
    $p2 = PengajuanHonor::whereHasMorph('honorable', [HonorBimbinganKhusus::class], fn ($q) => $q->where('monitoring_id', 'mon-sosiologi-2'))->first();

    expect($p1->transport)->toBeTrue()
        ->and($p2->transport)->toBeFalse()
        ->and((float) $p1->total_amount)->toBe(210000.0)
        ->and((float) $p2->total_amount)->toBe(150000.0);
});

test('BimbinganKhususHonorImporter throws when fee is not active', function () {
    $rows = [[
        'guru_id' => 'GURU-03', 'guru' => ['nama_guru' => 'Joko Tingkir', 'transport' => true, 'is_alternate' => false],
        'binsus_id' => 'binsus-missing', 'unit' => 'SMA',
        'detail_pertemuan' => [
            ['monitoring_id' => 'mon-x', 'tanggal' => '2026-09-08', 'approved_kepala_unit_at' => '2026-09-08 10:00:00'],
        ],
    ]];

    try {
        BimbinganKhususHonorImporter::import([], $rows);
        $this->fail('Expected RuntimeException for missing fee.');
    } catch (\RuntimeException $e) {
        expect($e->getMessage())->toContain('Fee Bimbingan Khusus belum tersedia/aktif');
    }

    expect(HonorBimbinganKhusus::count())->toBe(0);
});

test('BimbinganKhususHonorImporter throws when approved_kepala_unit_at is blank', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    MasterFeeBimbinganKhusus::create([
        'binsus_id' => 'binsus-401', 'unit_id' => 'c8867c56-af7d-4fdd-a6ac-cc0fa081ed95', 'id_organization' => $org->id,
        'nama_kegiatan' => 'Kimia Khusus', 'fee_pertemuan' => 150000, 'is_active' => true,
    ]);

    $rows = [[
        'guru_id' => 'GURU-04', 'guru' => ['nama_guru' => 'Joko Tingkir', 'transport' => true, 'is_alternate' => false],
        'binsus_id' => 'binsus-401', 'unit' => 'SMA',
        'detail_pertemuan' => [
            ['monitoring_id' => 'mon-y', 'tanggal' => '2026-09-08', 'approved_kepala_unit_at' => null],
        ],
    ]];

    try {
        BimbinganKhususHonorImporter::import([], $rows);
        $this->fail('Expected RuntimeException for blank approved_kepala_unit_at.');
    } catch (\RuntimeException $e) {
        expect($e->getMessage())->toContain('belum disetujui oleh Kepala Unit');
    }

    expect(HonorBimbinganKhusus::count())->toBe(0);
});

test('ApprovalHonorKeuangan approve action cascades to all teachers in same monitoring_id session for Bimbingan Khusus', function () {
    Http::fake([
        '*/ws1/laporan-kehadiran/approve-binsus*' => Http::response([
            'success' => true,
            'monitoring_id' => 'mon-session-shared-binsus',
            'message' => 'Laporan Bimbingan Khusus disetujui',
        ], 200),
    ]);

    $org = Organization::create(['nama_organization' => 'SMA']);

    $guru1 = HonorBimbinganKhusus::create([
        'binsus_id' => 'binsus-cascade-1',
        'monitoring_id' => 'mon-session-shared-binsus',
        'pelatih_id' => 'GURU-BINSUS-01',
        'nama_pelatih' => 'GURU PERTAMA',
        'nama_kegiatan' => 'Bimbingan Matematika Bersama',
        'fee' => 160000,
        'bulan' => 9,
        'tanggal_pertemuan' => '2026-09-18',
        'id_organization' => $org->id,
        'api_approval_status' => 'pending',
    ]);
    $guru1->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $guru2 = HonorBimbinganKhusus::create([
        'binsus_id' => 'binsus-cascade-1',
        'monitoring_id' => 'mon-session-shared-binsus',
        'pelatih_id' => 'GURU-BINSUS-02',
        'nama_pelatih' => 'GURU KEDUA',
        'nama_kegiatan' => 'Bimbingan Matematika Bersama',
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

    $approveAction->record($guru1->pengajuanHonor)->call();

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

    Http::assertSent(function ($request) {
        $data = $request->data();
        return str_contains($request->url(), '/ws1/laporan-kehadiran/approve-binsus')
            && $data['monitoring_id'] === 'mon-session-shared-binsus'
            && $data['status'] === 'approve_finance'
            && $data['status_before'] === 'pending';
    });
});

test('BimbinganKhusus public API endpoints require valid API key and return correct payload', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);

    MasterFeeBimbinganKhusus::create([
        'binsus_id' => 'binsus-rates-1',
        'unit_id' => 'unit-sma',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'Bimbingan Astronomi',
        'fee_pertemuan' => 190000,
        'fee_alternate' => 95000,
        'is_active' => true,
    ]);

    $honor = HonorBimbinganKhusus::create([
        'binsus_id' => 'binsus-rates-1',
        'binsus_kelas_id' => 'bk-astro-1',
        'monitoring_id' => 'mon-api-binsus-001',
        'pelatih_id' => 'GURU-ASTRO',
        'nama_pelatih' => 'PROF AHMAD',
        'nama_kegiatan' => 'Bimbingan Astronomi',
        'fee' => 190000,
        'bulan' => 9,
        'tanggal_pertemuan' => '2026-09-12',
        'id_organization' => $org->id,
    ]);

    $honor->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'transport' => true,
        'approved_at' => now(),
    ]);

    // 1. Unauthorized when missing API key
    $this->getJson('/api/public/bimbingan-khusus/honor-pelatih?pelatih_id=GURU-ASTRO')->assertStatus(401);
    $this->getJson('/api/public/bimbingan-khusus/gaji?pelatih_id=GURU-ASTRO')->assertStatus(401);
    $this->getJson('/api/public/bimbingan-khusus/rates')->assertStatus(401);

    // 2. Rates (existing endpoint, now cached)
    $this->getJson('/api/public/bimbingan-khusus/rates', ['X-API-Key' => 'test-ws2-key'])
        ->assertOk()
        ->assertJson(['success' => true])
        ->assertJsonFragment([
            'binsus_id' => 'binsus-rates-1',
            'nama_kegiatan' => 'Bimbingan Astronomi',
            'fee' => 190000,
            'fee_alternate' => 95000,
        ]);

    // Refresh bypasses the cached rates payload without changing the contract.
    $this->getJson('/api/public/bimbingan-khusus/rates?refresh=1', ['X-API-Key' => 'test-ws2-key'])
        ->assertOk()
        ->assertJsonPath('data.0.binsus_id', 'binsus-rates-1');

    // 3. Honor Pelatih
    $this->getJson('/api/public/bimbingan-khusus/honor-pelatih?pelatih_id=GURU-ASTRO', ['X-API-Key' => 'test-ws2-key'])
        ->assertOk()
        ->assertJsonPath('summary.total_records', 1)
        ->assertJsonPath('summary.total_honor', 190000)
        ->assertJsonPath('summary.total_transport', 60000)
        ->assertJsonPath('summary.total_diterima', 250000)
        ->assertJsonPath('data.0.binsus_id', 'binsus-rates-1')
        ->assertJsonPath('data.0.binsus_kelas_id', 'bk-astro-1')
        ->assertJsonPath('data.0.guru_id', 'GURU-ASTRO');

    // Alias honor-guru behaves identically.
    $this->getJson('/api/public/bimbingan-khusus/honor-guru?guru_id=GURU-ASTRO', ['X-API-Key' => 'test-ws2-key'])
        ->assertOk()
        ->assertJsonPath('summary.total_records', 1);

    // 4. Gaji
    $this->getJson('/api/public/bimbingan-khusus/gaji?pelatih_id=GURU-ASTRO', ['X-API-Key' => 'test-ws2-key'])
        ->assertOk()
        ->assertJsonPath('data.0.id_guru', 'GURU-ASTRO')
        ->assertJsonPath('data.0.binsus_id', 'binsus-rates-1')
        ->assertJsonPath('data.0.binsus_name', 'Bimbingan Astronomi')
        ->assertJsonPath('data.0.total_gaji', 250000);
});
