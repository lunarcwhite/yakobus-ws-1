<?php

use App\Models\Ekstrakurikuler;
use App\Models\Employee;
use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorEkskur;
use App\Models\HonorPendalamanMateri;
use App\Models\MasterFeeBinaPrestasiAkademik;
use App\Models\MasterFeeBinaPrestasiNonAkademik;
use App\Models\MasterFeePendalamanMateri;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Services\BinaPrestasi\BinaPrestasiAkademikHonorImporter;
use App\Services\BinaPrestasi\BinaPrestasiNonAkademikHonorImporter;
use App\Services\Ekskur\EkskurHonorImporter;
use App\Services\PendalamanMateri\PendalamanMateriHonorImporter;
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
    Schema::dropIfExists('honor');
    Schema::dropIfExists('honor_bina_prestasi_akademik');
    Schema::dropIfExists('honor_bina_prestasi_non_akademik');
    Schema::dropIfExists('honor_pendalaman_materi');
    Schema::dropIfExists('master_fee_bina_prestasi_akademik');
    Schema::dropIfExists('master_fee_bina_prestasi_non_akademik');
    Schema::dropIfExists('master_fee_pendalaman_materi');
    Schema::dropIfExists('ekstrakurikulers');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('fee_transports');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('tahun_pelajaran');

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->date('tanggal_mulai');
        $table->date('tanggal_selesai');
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

    Schema::create('program_kerja', function (Blueprint $table) {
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

    Schema::create('ekstrakurikulers', function (Blueprint $table) {
        $table->id();
        $table->string('nama_ekskul');
        $table->string('ekskur_api_id')->nullable();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->decimal('fee_pertemuan', 15, 2)->nullable();
        $table->timestamps();
    });

    Schema::create('master_fee_bina_prestasi_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('bp_id')->index();
        $table->string('unit_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('nama_kegiatan');
        $table->decimal('fee_pertemuan', 15, 2)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('master_fee_bina_prestasi_non_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('bpn_id')->index();
        $table->string('unit_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('nama_kegiatan');
        $table->decimal('fee_pertemuan', 15, 2)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('master_fee_pendalaman_materi', function (Blueprint $table) {
        $table->id();
        $table->string('pm_id')->index();
        $table->string('unit_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('nama_kegiatan');
        $table->decimal('fee_pertemuan', 15, 2)->default(0);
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
        $table->integer('bulan');
        $table->string('ekstrakurikuler')->nullable();
        $table->string('nama_program_api')->nullable();
        $table->string('guru_pendukung_api')->nullable();
        $table->date('tanggal_pertemuan');
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('unit')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('link_absensi')->nullable();
        $table->string('monitoring_id')->nullable()->index();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('honor_bina_prestasi_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('monitoring_id')->nullable()->index();
        $table->string('bp_id');
        $table->string('bp_kelas_id')->nullable();
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan');
        $table->integer('bulan');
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
        $table->string('monitoring_id')->nullable()->index();
        $table->string('bpn_id');
        $table->string('bpn_kelas_id')->nullable();
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan');
        $table->integer('bulan');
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
        $table->string('monitoring_id')->nullable()->index();
        $table->string('pm_id');
        $table->string('pm_kelas_id')->nullable();
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan');
        $table->integer('bulan');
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
        $table->nullableMorphs('honorable');
        $table->string('source')->default('Ekskur');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->string('kegiatan')->nullable();
        $table->string('unit')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('bulan')->nullable();
        $table->integer('tahun')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(false);
        $table->decimal('total_amount', 15, 2)->default(0);
        $table->string('status_approval')->default('DIAPPROVE_KEPALA_UNIT');
        $table->string('tanggal')->nullable();
        $table->dateTime('submitted_at')->nullable();
        $table->dateTime('approved_ku_at')->nullable();
        $table->dateTime('approved_at')->nullable();
        $table->dateTime('rejected_at')->nullable();
        $table->text('catatan')->nullable();
        $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
        $table->timestamps();
    });
});

test('EkskurHonorImporter throws RuntimeException when approved_kepala_unit_at is null or missing', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    Ekstrakurikuler::create([
        'ekskur_api_id' => 'ekskul-001',
        'nama_ekskul' => 'Futsal',
        'fee_pertemuan' => 150000,
        'id_organization' => $org->id,
    ]);

    Http::fake([
        '*/laporan-kehadiran-pelatih*' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'ekskul_id' => 'ekskul-001',
                    'ekstrakurikuler' => 'Futsal',
                    'guru_aktor_pendukung' => 'Coach Joni',
                    'unit' => 'SMA',
                    'pelatih' => ['id' => 'PEL-JONI', 'transport' => true],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-futsal-01',
                            'tanggal' => '2026-08-10',
                            'approval_status' => 'pending',
                            'approved_kepala_unit_at' => null, // NULL!
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    expect(fn () => EkskurHonorImporter::import(['bulan' => 8, 'tahun' => 2026]))
        ->toThrow(\RuntimeException::class, 'belum disetujui oleh Kepala Unit (approved_kepala_unit_at kosong)');

    expect(HonorEkskur::count())->toBe(0);
});

test('EkskurHonorImporter throws RuntimeException when approved_kepala_unit_at is empty string', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    Ekstrakurikuler::create([
        'ekskur_api_id' => 'ekskul-002',
        'nama_ekskul' => 'Renang',
        'fee_pertemuan' => 120000,
        'id_organization' => $org->id,
    ]);

    Http::fake([
        '*/laporan-kehadiran-pelatih*' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'ekskul_id' => 'ekskul-002',
                    'ekstrakurikuler' => 'Renang',
                    'guru_aktor_pendukung' => 'Coach Michael',
                    'unit' => 'SMA',
                    'pelatih' => ['id' => 'PEL-MICHAEL', 'transport' => true],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-renang-01',
                            'tanggal' => '2026-08-12',
                            'approval_status' => 'pending',
                            'approved_kepala_unit_at' => '', // EMPTY STRING!
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    expect(fn () => EkskurHonorImporter::import(['bulan' => 8, 'tahun' => 2026]))
        ->toThrow(\RuntimeException::class, 'belum disetujui oleh Kepala Unit (approved_kepala_unit_at kosong)');

    expect(HonorEkskur::count())->toBe(0);
});

test('BinaPrestasiAkademikHonorImporter throws RuntimeException when approved_kepala_unit_at is blank', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    MasterFeeBinaPrestasiAkademik::create([
        'bp_id' => 'bp-fisika-1',
        'unit_id' => '1',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'Fisika Terapan',
        'fee_pertemuan' => 200000,
        'is_active' => true,
    ]);

    Http::fake([
        '*/ws1/units' => Http::response(['data' => [['id' => '1', 'name' => 'SMA']]], 200),
        '*/laporan-kehadiran-pelatih-bp*' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'bp_id' => 'bp-fisika-1',
                    'unit' => ['id' => '1', 'nama' => 'SMA'],
                    'guru_aktor_pendukung' => 'Prof. Einstein',
                    'pelatih' => ['id' => 'PEL-EINSTEIN', 'transport' => true],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-fisika-01',
                            'tanggal' => '2026-08-14',
                            'approval_status' => 'pending',
                            // approved_kepala_unit_at missing
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    expect(fn () => BinaPrestasiAkademikHonorImporter::import(['bulan' => 8, 'tahun' => 2026]))
        ->toThrow(\RuntimeException::class, 'belum disetujui oleh Kepala Unit (approved_kepala_unit_at kosong)');

    expect(HonorBinaPrestasiAkademik::count())->toBe(0);
});

test('BinaPrestasiNonAkademikHonorImporter throws RuntimeException when approved_kepala_unit_at is blank', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    MasterFeeBinaPrestasiNonAkademik::create([
        'bpn_id' => 'bpn-paduan-suara',
        'unit_id' => '1',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'Paduan Suara',
        'fee_pertemuan' => 175000,
        'is_active' => true,
    ]);

    Http::fake([
        '*/ws1/units' => Http::response(['data' => [['id' => '1', 'name' => 'SMA']]], 200),
        '*/laporan-kehadiran-pelatih-bpn*' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'bpn_id' => 'bpn-paduan-suara',
                    'unit' => ['id' => '1', 'nama' => 'SMA'],
                    'guru_aktor_pendukung' => 'Soprano Leader',
                    'pelatih' => ['id' => 'PEL-SOPRANO', 'transport' => true],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-choir-01',
                            'tanggal' => '2026-08-16',
                            'approval_status' => 'pending',
                            'approved_kepala_unit_at' => null,
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    expect(fn () => BinaPrestasiNonAkademikHonorImporter::import(['bulan' => 8, 'tahun' => 2026]))
        ->toThrow(\RuntimeException::class, 'belum disetujui oleh Kepala Unit (approved_kepala_unit_at kosong)');

    expect(HonorBinaPrestasiNonAkademik::count())->toBe(0);
});

test('PendalamanMateriHonorImporter throws RuntimeException when approved_kepala_unit_at is blank', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    MasterFeePendalamanMateri::create([
        'pm_id' => 'pm-kimia-1',
        'unit_id' => 'unit-sma',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'Kimia SBMPTN',
        'fee_pertemuan' => 180000,
        'is_active' => true,
    ]);

    Http::fake([
        '*/laporan-kehadiran-guru-pm*' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'guru_id' => 'GURU-KIMIA-01',
                    'guru' => [
                        'nama_guru' => 'Bu Marie Curie',
                        'transport' => true,
                    ],
                    'pm_id' => 'pm-kimia-1',
                    'unit' => ['id' => 'unit-sma', 'name' => 'SMA'],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-kimia-01',
                            'tanggal' => '2026-08-18',
                            'approval_status' => 'pending',
                            'approved_kepala_unit_at' => '   ', // whitespace only!
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    expect(fn () => PendalamanMateriHonorImporter::import())
        ->toThrow(\RuntimeException::class, 'belum disetujui oleh Kepala Unit (approved_kepala_unit_at kosong)');

    expect(HonorPendalamanMateri::count())->toBe(0);
});

test('EkskurHonorImporter successfully imports when approved_kepala_unit_at is valid', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Taekwondo',
        'id_organization' => $org->id,
    ]);
    Ekstrakurikuler::create([
        'ekskur_api_id' => 'ekskul-valid',
        'nama_ekskul' => 'Taekwondo',
        'fee_pertemuan' => 150000,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
    ]);

    Http::fake([
        '*/laporan-kehadiran-pelatih*' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'ekskul_id' => 'ekskul-valid',
                    'ekstrakurikuler' => 'Taekwondo',
                    'guru_aktor_pendukung' => 'Master Lee',
                    'unit' => 'SMA',
                    'pelatih' => ['id' => 'PEL-LEE', 'transport' => true],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-tkd-01',
                            'tanggal' => '2026-08-10',
                            'approval_status' => 'approved_kepala_unit',
                            'approved_kepala_unit_at' => '2026-08-10 14:00:00',
                            'submitted_at' => '2026-08-10 12:00:00',
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $count = EkskurHonorImporter::import(['bulan' => 8, 'tahun' => 2026]);

    expect($count)->toBe(1);
    expect(HonorEkskur::count())->toBe(1);

    $honor = HonorEkskur::first();
    expect($honor->monitoring_id)->toBe('mon-tkd-01');
    expect($honor->pengajuanHonor?->approved_ku_at?->format('Y-m-d H:i:s'))->toBe('2026-08-10 14:00:00');
});
