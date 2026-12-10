<?php

use App\Models\Ekstrakurikuler;
use App\Models\Employee;
use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorBimbinganKhusus;
use App\Models\HonorEkskur;
use App\Models\HonorPendalamanMateri;
use App\Models\MasterFeeBinaPrestasiAkademik;
use App\Models\MasterFeeBinaPrestasiNonAkademik;
use App\Models\MasterFeeBimbinganKhusus;
use App\Models\MasterFeePendalamanMateri;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\ProgramKerja;
use App\Services\Ekskur\EkskurHonorImporter;
use App\Services\Honor\Ws2HonorFixDataService;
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

    Schema::dropIfExists('notifications');
    Schema::dropIfExists('users');
    Schema::dropIfExists('pengajuan_honors');
    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::dropIfExists('honor');
    Schema::dropIfExists('honor_bina_prestasi_akademik');
    Schema::dropIfExists('honor_bina_prestasi_non_akademik');
    Schema::dropIfExists('honor_pendalaman_materi');
    Schema::dropIfExists('honor_bimbingan_khusus');
    Schema::dropIfExists('master_fee_bimbingan_khusus');
    Schema::dropIfExists('master_fee_bina_prestasi_akademik');
    Schema::dropIfExists('master_fee_bina_prestasi_non_akademik');
    Schema::dropIfExists('master_fee_pendalaman_materi');
    Schema::dropIfExists('fee_transports');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('tahun_pelajaran');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('ekstrakurikulers');

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->timestamps();
    });

    Schema::create('notifications', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->string('type');
        $table->morphs('notifiable');
        $table->text('data');
        $table->timestamp('read_at')->nullable();
        $table->timestamps();
    });

    if (! Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
        $table->timestamps();
    });

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran')->nullable();
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable();
        $table->string('kode_program_kerja')->nullable();
        $table->integer('status_input_project')->default(1);
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_bidang')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('ekstrakurikulers', function (Blueprint $table) {
        $table->id();
        $table->string('nama_ekskul')->nullable();
        $table->string('ekskur_api_id')->nullable();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->decimal('fee_pertemuan', 15, 2)->default(100000);
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama');
        $table->string('pelatih_id')->nullable();
        $table->string('status_kepegawaian')->nullable();
        $table->timestamps();
    });

    Schema::create('master_fee_bina_prestasi_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('bp_id')->nullable();
        $table->string('unit_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->decimal('fee_pertemuan', 15, 2)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('master_fee_bina_prestasi_non_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('bpn_id')->nullable();
        $table->string('unit_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->decimal('fee_pertemuan', 15, 2)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('master_fee_pendalaman_materi', function (Blueprint $table) {
        $table->id();
        $table->string('pm_id')->nullable();
        $table->string('unit_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->decimal('fee_pertemuan', 15, 2)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('master_fee_bimbingan_khusus', function (Blueprint $table) {
        $table->id();
        $table->string('binsus_id')->nullable();
        $table->string('unit_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->decimal('fee_pertemuan', 15, 2)->default(0);
        $table->decimal('fee_alternate', 18, 5)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('honor', function (Blueprint $table) {
        $table->id();
        $table->unsignedInteger('bulan')->nullable();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('unit')->nullable();
        $table->string('ekstrakurikuler')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('nama_program_api')->nullable();
        $table->string('guru_pendukung_api')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->string('monitoring_id')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->boolean('is_alternate')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('honor_bina_prestasi_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('monitoring_id')->nullable();
        $table->string('bp_id')->nullable();
        $table->string('bp_kelas_id')->nullable();
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->boolean('is_alternate')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->unsignedInteger('bulan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('honor_bina_prestasi_non_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('monitoring_id')->nullable();
        $table->string('bpn_id')->nullable();
        $table->string('bpn_kelas_id')->nullable();
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->boolean('is_alternate')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->unsignedInteger('bulan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('honor_pendalaman_materi', function (Blueprint $table) {
        $table->id();
        $table->string('monitoring_id')->nullable();
        $table->string('pm_id')->nullable();
        $table->string('pm_kelas_id')->nullable();
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->boolean('is_alternate')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->unsignedInteger('bulan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('honor_bimbingan_khusus', function (Blueprint $table) {
        $table->id();
        $table->string('monitoring_id')->nullable();
        $table->string('binsus_id')->nullable();
        $table->string('binsus_kelas_id')->nullable();
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->boolean('is_alternate')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->unsignedInteger('bulan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function (Blueprint $table) {
        $table->id();
        $table->morphs('honorable');
        $table->string('bulan')->nullable();
        $table->string('tahun')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->decimal('total_amount', 15, 2)->default(0);
        $table->boolean('transport')->default(false);
        $table->string('source')->nullable();
        $table->string('tanggal')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->boolean('is_alternate')->nullable();
        $table->string('status_approval')->default('pending');
        $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
        $table->timestamp('submitted_at')->nullable();
        $table->timestamp('approved_ku_at')->nullable();
        $table->timestamp('approved_at')->nullable();
        $table->timestamp('rejected_at')->nullable();
        $table->text('catatan')->nullable();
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
});

test('Ws2HonorFixDataService can clean and extract monitoring IDs', function () {
    $service = new Ws2HonorFixDataService();

    // From string with newlines, commas, and quotes
    $raw = "  \"uuid-1\" \n uuid-2, uuid-3; 'uuid-4'   \n\n  uuid-1 ";
    $extracted = $service->extractCleanMonitoringIds($raw);

    expect($extracted)->toEqual(['uuid-1', 'uuid-2', 'uuid-3', 'uuid-4']);

    // From array
    $arrayInput = ['uuid-a ', " 'uuid-b'", 'uuid-a'];
    $extractedArray = $service->extractCleanMonitoringIds($arrayInput);

    expect($extractedArray)->toEqual(['uuid-a', 'uuid-b']);
});

test('Ws2HonorFixDataService throws InvalidArgumentException if monitoring IDs are empty', function () {
    $service = new Ws2HonorFixDataService();

    expect(fn() => $service->importByMonitoringIds('ekskur', '   '))
        ->toThrow(InvalidArgumentException::class, 'Daftar Monitoring ID tidak boleh kosong atau tidak valid.');
});

test('Ws2HonorFixDataService throws InvalidArgumentException for invalid category', function () {
    $service = new Ws2HonorFixDataService();

    expect(fn() => $service->importByMonitoringIds('invalid_category', 'some-uuid'))
        ->toThrow(InvalidArgumentException::class, "Kategori honor 'invalid_category' tidak dikenali.");
});

test('Ws2HonorFixDataService imports Ekskur data and syncs PengajuanHonor polymorphic relation', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    $proker = ProgramKerja::create(['name' => 'Proker Ekskur', 'id_organization' => $org->id]);
    $ekskur = Ekstrakurikuler::create([
        'nama_ekskul' => 'Mini Soccer',
        'ekskur_api_id' => 'ekskul-uuid-1',
        'id_program_kerja' => $proker->id,
        'fee_pertemuan' => 150000,
    ]);
    Employee::create(['nama' => 'Eko Dwi Purnomo', 'pelatih_id' => 'coach-uuid-1']);

    Http::fake([
        'https://ws2-test.test/api/laporan-kehadiran-pelatih/fix-data*' => Http::response([
            'data' => [
                [
                    'unit' => 'SMA',
                    'bulan' => 'Agustus',
                    'nama_program' => 'Kegiatan Ekstrakurikuler',
                    'guru_aktor_pendukung' => 'Eko Dwi Purnomo',
                    'pelatih_id' => 'coach-uuid-1',
                    'pelatih' => [
                        'id' => 'coach-uuid-1',
                        'nama_pelatih' => 'Eko Dwi Purnomo',
                        'transport' => true,
                    ],
                    'ekstrakurikuler' => 'Mini Soccer',
                    'ekskul_id' => 'ekskul-uuid-1',
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-uuid-101',
                            'tanggal' => '2026-08-10',
                            'approved_kepala_unit_at' => '2026-08-11 10:00:00',
                            'submitted_at' => '2026-08-11 09:00:00',
                            'approval_status' => 'pending',
                            'jam_mulai' => '15:30:00',
                            'jam_selesai' => '17:30:00',
                        ],
                    ],
                ],
            ],
            'summary' => ['total_pertemuan' => 1],
        ], 200),
    ]);

    $service = new Ws2HonorFixDataService();
    $importedCount = $service->importByMonitoringIds(Ws2HonorFixDataService::CATEGORY_EKSKUR, 'mon-uuid-101');

    expect($importedCount)->toBe(1);

    $honor = HonorEkskur::where('monitoring_id', 'mon-uuid-101')->first();
    expect($honor)->not->toBeNull();
    expect($honor->ekstrakurikuler)->toBe('Mini Soccer');
    expect((float) $honor->fee)->toBe(150000.0);

    // Verifikasi polymorphic PengajuanHonor
    $pengajuan = PengajuanHonor::where('honorable_type', HonorEkskur::class)
        ->where('honorable_id', $honor->id)
        ->first();
    expect($pengajuan)->not->toBeNull();
    expect($pengajuan->kegiatan)->toBe('Mini Soccer');
    expect($pengajuan->unit)->toBe('SMA');
    expect($pengajuan->source)->toBe('Ekskur');
});

test('Ws2HonorFixDataService imports Pendalaman Materi data and syncs PengajuanHonor polymorphic relation', function () {
    $org = Organization::create(['nama_organization' => 'SMP']);
    MasterFeePendalamanMateri::create([
        'pm_id' => 'pm-uuid-1',
        'unit_id' => 'unit-smp-1',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'PM Matematika',
        'fee_pertemuan' => 125000,
        'is_active' => true,
    ]);

    Http::fake([
        'https://ws2-test.test/api/laporan-kehadiran-guru-pm/fix-data*' => Http::response([
            'data' => [
                [
                    'unit_id' => 'unit-smp-1',
                    'unit' => ['id' => 'unit-smp-1', 'nama' => 'SMP'],
                    'bulan' => 'Agustus',
                    'pm_id' => 'pm-uuid-1',
                    'pendalaman_materi' => 'PM Matematika',
                    'guru_aktor_pendukung' => 'Budi Santoso',
                    'pelatih_id' => 'coach-uuid-pm',
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-uuid-pm-201',
                            'tanggal' => '2026-08-15',
                            'approved_kepala_unit_at' => '2026-08-16 11:00:00',
                            'approval_status' => 'pending',
                            'jam_mulai' => '08:00:00',
                            'jam_selesai' => '10:00:00',
                        ],
                    ],
                ],
            ],
            'summary' => ['total_pertemuan' => 1],
        ], 200),
    ]);

    $service = new Ws2HonorFixDataService();
    $importedCount = $service->importByMonitoringIds(Ws2HonorFixDataService::CATEGORY_PM, ['mon-uuid-pm-201']);

    expect($importedCount)->toBe(1);

    $honor = HonorPendalamanMateri::where('monitoring_id', 'mon-uuid-pm-201')->first();
    expect($honor)->not->toBeNull();
    expect($honor->nama_kegiatan)->toBe('PM Matematika');
    expect((float) $honor->fee)->toBe(125000.0);

    // Verifikasi polymorphic PengajuanHonor
    $pengajuan = PengajuanHonor::where('honorable_type', HonorPendalamanMateri::class)
        ->where('honorable_id', $honor->id)
        ->first();
    expect($pengajuan)->not->toBeNull();
    expect($pengajuan->kegiatan)->toBe('PM Matematika');
    expect($pengajuan->source)->toBe('Pendalaman Materi');
});

test('Ws2HonorFixDataService imports Bimbingan Khusus data and syncs PengajuanHonor polymorphic relation', function () {
    $org = Organization::create(['nama_organization' => 'SMP']);
    MasterFeeBimbinganKhusus::create([
        'binsus_id' => 'binsus-uuid-1',
        'unit_id' => 'unit-smp-1',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'Bimbingan Ekonomi',
        'fee_pertemuan' => 125000,
        'is_active' => true,
    ]);

    Http::fake([
        'https://ws2-test.test/api/laporan-kehadiran-guru-binsus/fix-data*' => Http::response([
            'data' => [
                [
                    'unit' => ['id' => 'unit-smp-1', 'nama' => 'SMP'],
                    'binsus_id' => 'binsus-uuid-1',
                    'binsus_kelas_id' => 'bk-1',
                    'nama_binsus' => 'Bimbingan Ekonomi',
                    'nama_kelas' => 'IX A',
                    'guru_id' => 'guru-uuid-binsus',
                    'guru' => [
                        'nama_guru' => 'Budi Santoso',
                        'jenis' => 'Internal',
                        'transport' => true,
                    ],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-uuid-binsus-201',
                            'tanggal' => '2026-08-15',
                            'approved_kepala_unit_at' => '2026-08-16 11:00:00',
                            'approval_status' => 'approve_finance',
                            'status_pelatih' => 'approve_finance',
                            'jam_mulai' => '08:00:00',
                            'jam_selesai' => '10:00:00',
                        ],
                    ],
                ],
            ],
            'summary' => ['total_pertemuan' => 1],
        ], 200),
    ]);

    $service = new Ws2HonorFixDataService();
    $importedCount = $service->importByMonitoringIds(Ws2HonorFixDataService::CATEGORY_BINSUS, ['mon-uuid-binsus-201']);

    expect($importedCount)->toBe(1);
    expect(Ws2HonorFixDataService::getCategoryOptions())->toHaveKey(Ws2HonorFixDataService::CATEGORY_BINSUS);

    $honor = HonorBimbinganKhusus::where('monitoring_id', 'mon-uuid-binsus-201')->first();
    expect($honor)->not->toBeNull();
    expect($honor->nama_kegiatan)->toBe('Bimbingan Ekonomi');
    expect((float) $honor->fee)->toBe(125000.0);

    $pengajuan = PengajuanHonor::where('honorable_type', HonorBimbinganKhusus::class)
        ->where('honorable_id', $honor->id)
        ->first();
    expect($pengajuan)->not->toBeNull();
    expect($pengajuan->kegiatan)->toBe('Bimbingan Ekonomi');
    expect($pengajuan->source)->toBe('Bimbingan Khusus');
    expect($pengajuan->status_approval)->toBe(\App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE);
});

test('Ws2HonorFixDataService imports Bina Prestasi Akademik data and syncs PengajuanHonor polymorphic relation', function () {
    $org = Organization::create(['nama_organization' => 'SMP']);
    MasterFeeBinaPrestasiAkademik::create([
        'bp_id' => 'bp-uuid-1',
        'unit_id' => 'unit-smp-bp',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'Olimpiade IPA',
        'fee_pertemuan' => 140000,
        'is_active' => true,
    ]);

    Http::fake([
        'https://ws2-test.test/api/laporan-kehadiran-pelatih-bp/fix-data*' => Http::response([
            'data' => [
                [
                    'unit_id' => 'unit-smp-bp',
                    'unit' => ['id' => 'unit-smp-bp', 'nama' => 'SMP'],
                    'bulan' => 'Agustus',
                    'bp_id' => 'bp-uuid-1',
                    'bina_prestasi' => 'Olimpiade IPA',
                    'guru_aktor_pendukung' => 'Siti Nurhaliza',
                    'pelatih_id' => 'coach-uuid-bp',
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-uuid-bp-301',
                            'tanggal' => '2026-08-18',
                            'approved_kepala_unit_at' => '2026-08-19 10:00:00',
                            'approval_status' => 'pending',
                            'jam_mulai' => '13:00:00',
                            'jam_selesai' => '15:00:00',
                        ],
                    ],
                ],
            ],
            'summary' => ['total_pertemuan' => 1],
        ], 200),
    ]);

    $service = new Ws2HonorFixDataService();
    $importedCount = $service->importByMonitoringIds(Ws2HonorFixDataService::CATEGORY_BP_AKADEMIK, ['mon-uuid-bp-301']);

    expect($importedCount)->toBe(1);

    $honor = HonorBinaPrestasiAkademik::where('monitoring_id', 'mon-uuid-bp-301')->first();
    expect($honor)->not->toBeNull();
    expect($honor->nama_kegiatan)->toBe('Olimpiade IPA');
    expect((float) $honor->fee)->toBe(140000.0);

    $pengajuan = PengajuanHonor::where('honorable_type', HonorBinaPrestasiAkademik::class)
        ->where('honorable_id', $honor->id)
        ->first();
    expect($pengajuan)->not->toBeNull();
    expect($pengajuan->kegiatan)->toBe('Olimpiade IPA');
    expect($pengajuan->source)->toBe('Bina Prestasi Akademik');
});

test('Ws2HonorFixDataService imports Bina Prestasi Non-Akademik data and syncs PengajuanHonor polymorphic relation', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    MasterFeeBinaPrestasiNonAkademik::create([
        'bpn_id' => 'bpn-uuid-1',
        'unit_id' => 'unit-sma-bpn',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'Band & Vokal',
        'fee_pertemuan' => 160000,
        'is_active' => true,
    ]);

    Http::fake([
        'https://ws2-test.test/api/laporan-kehadiran-pelatih-bpn/fix-data*' => Http::response([
            'data' => [
                [
                    'unit_id' => 'unit-sma-bpn',
                    'unit' => ['id' => 'unit-sma-bpn', 'nama' => 'SMA'],
                    'bulan' => 'Agustus',
                    'bpn_id' => 'bpn-uuid-1',
                    'bina_prestasi_non_akademik' => 'Band & Vokal',
                    'guru_aktor_pendukung' => 'Ahmad Dani',
                    'pelatih_id' => 'coach-uuid-bpn',
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-uuid-bpn-401',
                            'tanggal' => '2026-08-20',
                            'approved_kepala_unit_at' => '2026-08-21 14:00:00',
                            'approval_status' => 'pending',
                            'jam_mulai' => '15:00:00',
                            'jam_selesai' => '17:00:00',
                        ],
                    ],
                ],
            ],
            'summary' => ['total_pertemuan' => 1],
        ], 200),
    ]);

    $service = new Ws2HonorFixDataService();
    $importedCount = $service->importByMonitoringIds(Ws2HonorFixDataService::CATEGORY_BP_NON_AKADEMIK, ['mon-uuid-bpn-401']);

    expect($importedCount)->toBe(1);

    $honor = HonorBinaPrestasiNonAkademik::where('monitoring_id', 'mon-uuid-bpn-401')->first();
    expect($honor)->not->toBeNull();
    expect($honor->nama_kegiatan)->toBe('Band & Vokal');
    expect((float) $honor->fee)->toBe(160000.0);

    $pengajuan = PengajuanHonor::where('honorable_type', HonorBinaPrestasiNonAkademik::class)
        ->where('honorable_id', $honor->id)
        ->first();
    expect($pengajuan)->not->toBeNull();
    expect($pengajuan->kegiatan)->toBe('Band & Vokal');
    expect($pengajuan->source)->toBe('Bina Prestasi Non-Akademik');
});

test('Ws2HonorFixDataService throws RuntimeException if WS-2 returns error HTTP status', function () {
    Http::fake([
        'https://ws2-test.test/api/laporan-kehadiran-pelatih/fix-data*' => Http::response([
            'message' => 'Internal server error at WS-2',
        ], 500),
    ]);

    $service = new Ws2HonorFixDataService();

    expect(fn() => $service->importByMonitoringIds('ekskur', 'mon-uuid-err'))
        ->toThrow(RuntimeException::class, 'API WS-2 (ekskur) mengembalikan status error 500');
});

test('ApprovalHonorKeuangan defines fix_data_ws2 header action with category and monitoring_ids_raw fields', function () {
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    $user = \App\Models\User::create([
        'name' => 'Finance Staff',
        'email' => 'finance@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole($role);
    test()->actingAs($user);

    $page = new \App\Filament\Pages\Honor\ApprovalHonorKeuangan();
    $reflection = new ReflectionMethod($page, 'getHeaderActions');
    $reflection->setAccessible(true);
    $actions = $reflection->invoke($page);

    $fixDataAction = collect($actions)->flatMap(fn ($a) => $a instanceof \Filament\Actions\ActionGroup ? array_values($a->getFlatActions()) : [$a])->first(fn($a) => $a->getName() === 'fix_data_ws2');
    expect($fixDataAction)->not->toBeNull();
    $refSchema = new ReflectionProperty($fixDataAction, 'schema');
    $refSchema->setAccessible(true);
    $schemaComponents = $refSchema->getValue($fixDataAction);
    $componentNames = collect($schemaComponents)->map(fn($c) => $c->getName())->toArray();
    expect($componentNames)->toContain('category');
    expect($componentNames)->toContain('monitoring_ids_raw');
});

test('Ws2HonorFixDataService resolves category from polymorphic models correctly', function () {
    $ekskur = new HonorEkskur();
    $bpAkademik = new HonorBinaPrestasiAkademik();
    $bpNonAkademik = new HonorBinaPrestasiNonAkademik();
    $pm = new HonorPendalamanMateri();
    $binsus = new HonorBimbinganKhusus();
    $dummy = new ProgramKerja();

    expect(Ws2HonorFixDataService::resolveCategoryFromModel($ekskur))->toBe(Ws2HonorFixDataService::CATEGORY_EKSKUR);
    expect(Ws2HonorFixDataService::resolveCategoryFromModel($bpAkademik))->toBe(Ws2HonorFixDataService::CATEGORY_BP_AKADEMIK);
    expect(Ws2HonorFixDataService::resolveCategoryFromModel($bpNonAkademik))->toBe(Ws2HonorFixDataService::CATEGORY_BP_NON_AKADEMIK);
    expect(Ws2HonorFixDataService::resolveCategoryFromModel($pm))->toBe(Ws2HonorFixDataService::CATEGORY_PM);
    expect(Ws2HonorFixDataService::resolveCategoryFromModel($binsus))->toBe(Ws2HonorFixDataService::CATEGORY_BINSUS);
    expect(Ws2HonorFixDataService::resolveCategoryFromModel($dummy))->toBeNull();
    expect(Ws2HonorFixDataService::resolveCategoryFromModel(null))->toBeNull();
});

test('FixDataWs2Job executes service and sends database notification to user', function () {
    if (! Schema::hasTable('notifications')) {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    $user = \App\Models\User::create([
        'name' => 'Finance Job Tester',
        'email' => 'job_tester@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    $mockService = Mockery::mock(Ws2HonorFixDataService::class);
    $mockService->shouldReceive('importByMonitoringIds')
        ->once()
        ->with('ekskur', ['uuid-test-1', 'uuid-test-2'])
        ->andReturn(2);

    $mockService->shouldReceive('importByMonitoringIds')
        ->once()
        ->with('pm', ['uuid-pm-1'])
        ->andReturn(1);

    $job = new \App\Jobs\FixDataWs2Job($user->id, [
        'ekskur' => ['uuid-test-1', 'uuid-test-2'],
        'pm' => ['uuid-pm-1'],
    ]);

    $job->handle($mockService);

    expect($user->notifications()->count())->toBe(1);
    $notif = $user->notifications()->first();
    expect($notif->data['title'])->toContain('Berhasil');
    expect($notif->data['body'])->toContain('3 sesi pertemuan');
});

test('ApprovalHonorKeuangan table registers fix_data_ws2_row and fix_data_ws2_bulk actions', function () {
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    $user = \App\Models\User::create([
        'name' => 'Finance Table Tester',
        'email' => 'table_tester@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole($role);
    test()->actingAs($user);

    $livewire = new \App\Filament\Pages\Honor\ApprovalHonorKeuangan();
    $table = $livewire->table(new \Filament\Tables\Table($livewire));

    $rowAction = $table->getAction('fix_data_ws2_row');
    expect($rowAction)->not->toBeNull();
    expect($rowAction->getLabel())->toBe('Tarik Ulang Data');

    $bulkAction = null;
    foreach ($table->getToolbarActions() as $action) {
        if ($action instanceof \Filament\Actions\BulkActionGroup) {
            foreach ($action->getActions() as $subAction) {
                if ($subAction->getName() === 'fix_data_ws2_bulk') {
                    $bulkAction = $subAction;
                    break 2;
                }
            }
        }
    }

    expect($bulkAction)->not->toBeNull();
    expect($bulkAction->getLabel())->toBe('Tarik Ulang Data Terpilih');
});

test('ApprovalHonorKeuangan fix_data_ws2_bulk action dispatches FixDataWs2Job with calculated targets count', function () {
    \Illuminate\Support\Facades\Queue::fake();

    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    $user = \App\Models\User::create([
        'name' => 'Finance Bulk Tester',
        'email' => 'bulk_fix_tester@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole($role);
    test()->actingAs($user);

    $org = \App\Models\Organization::create(['nama_organization' => 'Unit Test Bulk']);
    $proker = \App\Models\ProgramKerja::create([
        'name' => 'Ekskul Test',
        'id_organization' => $org->id,
    ]);

    $ekskur1 = \App\Models\HonorEkskur::create([
        'bulan' => '9',
        'ekstrakurikuler' => 'Robotik',
        'guru_pendukung_api' => 'PELATIH 1',
        'tanggal_pertemuan' => '2026-09-01',
        'fee' => 150000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'monitoring_id' => 'mon-test-bulk-1',
        'pelatih_id' => 'PEL-1',
        'api_approval_status' => 'approved_finance',
    ]);

    $ekskur2 = \App\Models\HonorEkskur::create([
        'bulan' => '9',
        'ekstrakurikuler' => 'Robotik',
        'guru_pendukung_api' => 'PELATIH 2',
        'tanggal_pertemuan' => '2026-09-02',
        'fee' => 150000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'monitoring_id' => 'mon-test-bulk-2',
        'pelatih_id' => 'PEL-2',
        'api_approval_status' => 'approved_finance',
    ]);

    $livewire = new \App\Filament\Pages\Honor\ApprovalHonorKeuangan();
    $table = $livewire->table(new \Filament\Tables\Table($livewire));

    $bulkAction = null;
    foreach ($table->getToolbarActions() as $action) {
        if ($action instanceof \Filament\Actions\BulkActionGroup) {
            foreach ($action->getActions() as $subAction) {
                if ($subAction->getName() === 'fix_data_ws2_bulk') {
                    $bulkAction = $subAction;
                    break 2;
                }
            }
        }
    }

    expect($bulkAction)->not->toBeNull();

    $records = collect([$ekskur1->pengajuanHonor, $ekskur2->pengajuanHonor]);
    $bulkAction->call(['records' => $records]);

    \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\FixDataWs2Job::class, function ($job) use ($user) {
        return $job->userId === $user->id
            && isset($job->targets['ekskur'])
            && count($job->targets['ekskur']) === 2
            && in_array('mon-test-bulk-1', $job->targets['ekskur'])
            && in_array('mon-test-bulk-2', $job->targets['ekskur']);
    });
});

test('ApprovalHonorKeuangan checkSyncStatus completes fix_data sync and preserves active table filters', function () {
    $user = \App\Models\User::create([
        'name' => 'Finance Sync Tester',
        'email' => 'sync_fix_tester@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    test()->actingAs($user);

    cache()->put("ws2_sync_status_{$user->id}", [
        'status' => 'completed',
        'type' => 'fix_data',
        'total' => 5,
        'completed_at' => now()->toIso8601String(),
    ], 600);

    $page = new \App\Filament\Pages\Honor\ApprovalHonorKeuangan();
    $page->tableFilters = [
        'bulan' => ['value' => '9'],
        'unit' => ['value' => 'SMA'],
    ];
    $page->isSyncing = true;
    $page->checkSyncStatus();

    expect($page->isSyncing)->toBeFalse();
    expect(cache()->has("ws2_sync_status_{$user->id}"))->toBeFalse();
    expect($page->tableFilters)->toBe([
        'bulan' => ['value' => '9'],
        'unit' => ['value' => 'SMA'],
    ]);
});

test('ApprovalHonorKeuangan updatedActiveTab preserves active table filters', function () {
    $page = new \App\Filament\Pages\Honor\ApprovalHonorKeuangan();
    $page->tableFilters = [
        'bulan' => ['value' => '8'],
        'unit' => ['value' => 'SMP'],
    ];

    $page->activeTab = 'Approved';
    $page->updatedActiveTab();

    expect($page->tableFilters)->toBe([
        'bulan' => ['value' => '8'],
        'unit' => ['value' => 'SMP'],
    ]);
});

test('ApprovalHonorKeuangan updatedActiveTab with booted table deselects records and flushes cache without resetting filters', function () {
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    $user = \App\Models\User::create([
        'name' => 'Finance Tab Tester',
        'email' => 'tab_tester@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole($role);
    test()->actingAs($user);

    $page = new \App\Filament\Pages\Honor\ApprovalHonorKeuangan();
    $page->bootedInteractsWithTable();
    $page->tableFilters = [
        'bulan' => ['value' => '8'],
        'unit' => ['value' => 'SMP'],
    ];

    $page->activeTab = 'Approved';
    $page->updatedActiveTab();

    expect($page->tableFilters)->toBe([
        'bulan' => ['value' => '8'],
        'unit' => ['value' => 'SMP'],
    ]);
});

test('ApprovalHonorKeuangan selectTab and updatedActiveTab dynamically update table query to the selected tab', function () {
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    $user = \App\Models\User::create([
        'name' => 'Finance Tab Query Tester',
        'email' => 'tab_query_tester@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole($role);
    test()->actingAs($user);

    $page = new \App\Filament\Pages\Honor\ApprovalHonorKeuangan();
    $page->bootedInteractsWithTable();

    // 1. Initial Pending tab
    expect($page->activeTab)->toBe('Pending');
    $queryPending = $page->getTable()->getQuery();
    expect($queryPending->toSql())->toContain('"status_approval" = ?');
    expect($queryPending->getBindings())->toContain(\App\Enums\StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value);

    // 2. Switch to Approved tab
    $page->selectTab('Approved');
    expect($page->activeTab)->toBe('Approved');
    $queryApproved = $page->getTable()->getQuery();
    expect($queryApproved->toSql())->toContain('"status_approval" = ?');
    expect($queryApproved->toSql())->toContain('"rekap_honor_per_orang_id" is not null');
    expect($queryApproved->getBindings())->toContain(\App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE->value);

    // 3. Switch to Belum Ter-Rekap tab
    $page->selectTab('Belum Ter-Rekap');
    expect($page->activeTab)->toBe('Belum Ter-Rekap');
    $queryBelumRekap = $page->getTable()->getQuery();
    expect($queryBelumRekap->toSql())->toContain('"status_approval" = ?');
    expect($queryBelumRekap->toSql())->toContain('"rekap_honor_per_orang_id" is null');
    expect($queryBelumRekap->getBindings())->toContain(\App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE->value);

    // 4. Switch to Rejected tab
    $page->selectTab('Rejected');
    expect($page->activeTab)->toBe('Rejected');
    $queryRejected = $page->getTable()->getQuery();
    expect($queryRejected->toSql())->toContain('"status_approval" = ?');
    expect($queryRejected->getBindings())->toContain(\App\Enums\StatusApprovalProposal::DIREJECT_FINANCE->value);
});

test('ApprovalHonorKeuangan dispatchFixDataWs2 executes synchronously when queue is sync and does not get stuck in processing', function () {
    config(['queue.default' => 'sync']);

    $user = \App\Models\User::create([
        'name' => 'Finance Sync Queue Tester',
        'email' => 'sync_queue_tester@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    test()->actingAs($user);

    Http::fake([
        'https://ws2-test.test/api/laporan-kehadiran-pelatih/fix-data*' => Http::response([
            'data' => [],
            'summary' => ['total_pertemuan' => 0],
        ], 200),
    ]);

    $page = new \App\Filament\Pages\Honor\ApprovalHonorKeuangan();
    $page->bootedInteractsWithTable();

    $page->dispatchFixDataWs2(['ekskur' => ['uuid-test-sync-1']], 'Memulai penarikan...');

    expect($page->isSyncing)->toBeFalse();
    expect(cache()->has("ws2_sync_status_{$user->id}"))->toBeFalse();
});

test('Ws2HonorFixDataService throws descriptive exception if ngrok endpoint is offline', function () {
    Http::fake([
        'https://ws2-test.test/api/laporan-kehadiran-pelatih/fix-data*' => Http::response(
            'The endpoint test.ngrok-free.app is offline. ERR_NGROK_3200',
            404
        ),
    ]);

    $service = new Ws2HonorFixDataService();

    expect(fn() => $service->importByMonitoringIds('ekskur', 'mon-ngrok-1'))
        ->toThrow(\RuntimeException::class, 'Endpoint tunnel ngrok sedang offline');
});

test('EkskurHonorImporter deduplicates same monitoring_id and coach within identical batch payload', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    $proker = ProgramKerja::create(['name' => 'Proker Ekskur', 'id_organization' => $org->id]);
    Ekstrakurikuler::create([
        'nama_ekskul' => 'Futsal',
        'ekskur_api_id' => 'ekskul-dup-01',
        'id_program_kerja' => $proker->id,
        'fee_pertemuan' => 150000,
    ]);
    Employee::create(['nama' => 'Pelatih Futsal', 'pelatih_id' => 'coach-futsal-01']);

    $duplicatePayload = [
        [
            'unit' => 'SMA',
            'bulan' => 'Agustus',
            'nama_program' => 'Kegiatan Ekstrakurikuler',
            'guru_aktor_pendukung' => 'Pelatih Futsal',
            'pelatih_id' => 'coach-futsal-01',
            'pelatih' => ['id' => 'coach-futsal-01', 'nama_pelatih' => 'Pelatih Futsal', 'transport' => true],
            'ekstrakurikuler' => 'Futsal',
            'ekskul_id' => 'ekskul-dup-01',
            'detail_pertemuan' => [
                [
                    'monitoring_id' => 'mon-dup-101',
                    'tanggal' => '2026-08-10',
                    'approved_kepala_unit_at' => '2026-08-11 10:00:00',
                    'approval_status' => 'pending',
                ],
            ],
        ],
        [
            'unit' => 'SMA',
            'bulan' => 'Agustus',
            'nama_program' => 'Kegiatan Ekstrakurikuler',
            'guru_aktor_pendukung' => 'Pelatih Futsal',
            'pelatih_id' => 'coach-futsal-01',
            'pelatih' => ['id' => 'coach-futsal-01', 'nama_pelatih' => 'Pelatih Futsal', 'transport' => true],
            'ekstrakurikuler' => 'Futsal',
            'ekskul_id' => 'ekskul-dup-01',
            'detail_pertemuan' => [
                [
                    'monitoring_id' => 'mon-dup-101',
                    'tanggal' => '2026-08-10',
                    'approved_kepala_unit_at' => '2026-08-11 10:00:00',
                    'approval_status' => 'pending',
                ],
            ],
        ],
    ];

    $count = EkskurHonorImporter::import(['rows' => $duplicatePayload, 'is_fix_data' => true]);

    expect(HonorEkskur::where('monitoring_id', 'mon-dup-101')->count())->toBe(1);
    expect(PengajuanHonor::where('kegiatan', 'Futsal')->count())->toBe(1);
});

test('EkskurHonorImporter handles multiple distinct sessions on same date for same coach with single transport rule', function () {
    $org = Organization::create(['nama_organization' => 'SMP']);
    $proker = ProgramKerja::create(['name' => 'Proker Ekskur SMP', 'id_organization' => $org->id]);
    Ekstrakurikuler::create([
        'nama_ekskul' => 'Basket Sesi 1',
        'ekskur_api_id' => 'ekskul-basket-01',
        'id_program_kerja' => $proker->id,
        'fee_pertemuan' => 150000,
    ]);
    Ekstrakurikuler::create([
        'nama_ekskul' => 'Basket Sesi 2',
        'ekskur_api_id' => 'ekskul-basket-02',
        'id_program_kerja' => $proker->id,
        'fee_pertemuan' => 150000,
    ]);
    Employee::create(['nama' => 'Coach Multi Sesi', 'pelatih_id' => 'coach-multi-01']);

    $twoSessionsPayload = [
        [
            'unit' => 'SMP',
            'bulan' => 'Agustus',
            'nama_program' => 'Kegiatan Ekstrakurikuler',
            'guru_aktor_pendukung' => 'Coach Multi Sesi',
            'pelatih_id' => 'coach-multi-01',
            'pelatih' => ['id' => 'coach-multi-01', 'nama_pelatih' => 'Coach Multi Sesi', 'transport' => true],
            'ekstrakurikuler' => 'Basket Sesi 1',
            'ekskul_id' => 'ekskul-basket-01',
            'detail_pertemuan' => [
                [
                    'monitoring_id' => 'mon-sesi-1',
                    'tanggal' => '2026-08-15',
                    'approved_kepala_unit_at' => '2026-08-16 10:00:00',
                    'approval_status' => 'pending',
                ],
            ],
        ],
        [
            'unit' => 'SMP',
            'bulan' => 'Agustus',
            'nama_program' => 'Kegiatan Ekstrakurikuler',
            'guru_aktor_pendukung' => 'Coach Multi Sesi',
            'pelatih_id' => 'coach-multi-01',
            'pelatih' => ['id' => 'coach-multi-01', 'nama_pelatih' => 'Coach Multi Sesi', 'transport' => true],
            'ekstrakurikuler' => 'Basket Sesi 2',
            'ekskul_id' => 'ekskul-basket-02',
            'detail_pertemuan' => [
                [
                    'monitoring_id' => 'mon-sesi-2',
                    'tanggal' => '2026-08-15',
                    'approved_kepala_unit_at' => '2026-08-16 10:00:00',
                    'approval_status' => 'pending',
                ],
            ],
        ],
    ];

    EkskurHonorImporter::import(['rows' => $twoSessionsPayload, 'is_fix_data' => true]);

    $p1 = PengajuanHonor::where('kegiatan', 'Basket Sesi 1')->first();
    $p2 = PengajuanHonor::where('kegiatan', 'Basket Sesi 2')->first();

    expect($p1)->not->toBeNull();
    expect($p2)->not->toBeNull();
    expect($p1->tanggal)->toBe('15 Aug 2026');
    expect($p2->tanggal)->toBe('15 Aug 2026');

    expect($p1->transport)->toBeTrue();
    expect($p2->transport)->toBeFalse();
});

it('EkskurHonorImporter uses specific link_absensi for each meeting session instead of parent link', function () {
    $org = Organization::create(['nama_organization' => 'SMP']);
    $proker = ProgramKerja::create([
        'name' => 'Kegiatan Ekstrakurikuler',
        'id_organization' => $org->id,
    ]);
    Ekstrakurikuler::create([
        'nama_ekskul' => 'Futsal',
        'ekskur_api_id' => 'ekskul-futsal-01',
        'id_program_kerja' => $proker->id,
        'fee_pertemuan' => 150000,
    ]);
    Employee::create(['nama' => 'Coach Futsal', 'pelatih_id' => 'coach-futsal-01']);

    $payloadWithLinks = [
        [
            'unit' => 'SMP',
            'bulan' => 'Agustus',
            'nama_program' => 'Kegiatan Ekstrakurikuler',
            'guru_aktor_pendukung' => 'Coach Futsal',
            'pelatih_id' => 'coach-futsal-01',
            'pelatih' => ['id' => 'coach-futsal-01', 'nama_pelatih' => 'Coach Futsal', 'transport' => true],
            'ekstrakurikuler' => 'Futsal',
            'ekskul_id' => 'ekskul-futsal-01',
            'link_absensi' => '/kehadiran?jadwal_id=parent-fallback-link',
            'detail_pertemuan' => [
                [
                    'monitoring_id' => 'mon-futsal-sesi-1',
                    'tanggal' => '2026-08-01',
                    'link_absensi' => '/kehadiran?jadwal_id=sesi-1-unique-uuid',
                    'approved_kepala_unit_at' => '2026-08-02 10:00:00',
                    'approval_status' => 'pending',
                ],
                [
                    'monitoring_id' => 'mon-futsal-sesi-2',
                    'tanggal' => '2026-08-08',
                    'link_absensi' => '/kehadiran?jadwal_id=sesi-2-unique-uuid',
                    'approved_kepala_unit_at' => '2026-08-09 10:00:00',
                    'approval_status' => 'pending',
                ],
            ],
        ],
    ];

    EkskurHonorImporter::import(['rows' => $payloadWithLinks]);

    $h1 = HonorEkskur::where('monitoring_id', 'mon-futsal-sesi-1')->first();
    $h2 = HonorEkskur::where('monitoring_id', 'mon-futsal-sesi-2')->first();

    expect($h1)->not->toBeNull();
    expect($h2)->not->toBeNull();
    expect($h1->link_absensi)->toBe('/kehadiran?jadwal_id=sesi-1-unique-uuid');
    expect($h2->link_absensi)->toBe('/kehadiran?jadwal_id=sesi-2-unique-uuid');
    expect($h1->link_absensi)->not->toBe($h2->link_absensi);

    // Test saat update / fix data (tarik ulang data terpilih)
    $payloadUpdated = $payloadWithLinks;
    $payloadUpdated[0]['detail_pertemuan'][0]['link_absensi'] = '/kehadiran?jadwal_id=sesi-1-updated';
    $payloadUpdated[0]['detail_pertemuan'][1]['link_absensi'] = '/kehadiran?jadwal_id=sesi-2-updated';

    EkskurHonorImporter::import(['rows' => $payloadUpdated, 'is_fix_data' => true]);

    $h1Fresh = HonorEkskur::where('monitoring_id', 'mon-futsal-sesi-1')->first();
    $h2Fresh = HonorEkskur::where('monitoring_id', 'mon-futsal-sesi-2')->first();

    expect($h1Fresh->link_absensi)->toBe('/kehadiran?jadwal_id=sesi-1-updated');
    expect($h2Fresh->link_absensi)->toBe('/kehadiran?jadwal_id=sesi-2-updated');
});


