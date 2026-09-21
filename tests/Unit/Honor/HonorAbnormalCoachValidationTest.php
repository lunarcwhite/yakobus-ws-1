<?php

use App\Jobs\FixDataWs2Job;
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
use App\Models\User;
use App\Services\BinaPrestasi\BinaPrestasiAkademikHonorImporter;
use App\Services\BinaPrestasi\BinaPrestasiNonAkademikHonorImporter;
use App\Services\Ekskur\EkskurHonorImporter;
use App\Services\Honor\Ws2HonorFixDataService;
use App\Services\PendalamanMateri\PendalamanMateriHonorImporter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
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
        $table->string('employee_id')->nullable();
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
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan');
        $table->integer('bulan');
        $table->decimal('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('honor_bina_prestasi_non_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('monitoring_id')->nullable()->index();
        $table->string('bpn_id');
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->date('tanggal_pertemuan');
        $table->integer('bulan');
        $table->decimal('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('honor_pendalaman_materi', function (Blueprint $table) {
        $table->id();
        $table->string('monitoring_id')->nullable()->index();
        $table->string('pm_id');
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_pelatih')->nullable();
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

test('BinaPrestasiAkademikHonorImporter strictly blocks import when coach name is abnormal strip or missing', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    MasterFeeBinaPrestasiAkademik::create([
        'bp_id' => 'bp-001',
        'unit_id' => 'c8867c56-af7d-4fdd-a6ac-cc0fa081ed95',
        'nama_kegiatan' => 'Olimpiade Fisika',
        'fee_pertemuan' => 150000,
        'id_organization' => $org->id,
    ]);

    $abnormalPayload = [
        [
            'bp_id' => 'bp-001',
            'bina_prestasi' => 'Olimpiade Fisika',
            'guru_aktor_pendukung' => '-', // Abnormal strip!
            'pelatih_id' => 'pel-001',
            'pelatih' => null, // No coach object!
            'unit' => 'SMA',
            'unit_id' => 'c8867c56-af7d-4fdd-a6ac-cc0fa081ed95',
            'detail_pertemuan' => [
                [
                    'monitoring_id' => 'mon-abnormal-bpa',
                    'tanggal' => '2026-08-10',
                    'approved_kepala_unit_at' => '2026-08-11 10:00:00',
                ],
            ],
        ],
    ];

    expect(fn () => BinaPrestasiAkademikHonorImporter::import(['is_fix_data' => true], $abnormalPayload))
        ->toThrow(\RuntimeException::class, 'Data pelatih dari WS-2 tidak valid (nama pelatih kosong atau \'-\') pada kegiatan \'Olimpiade Fisika\' (monitoring_id: mon-abnormal-bpa)');

    expect(HonorBinaPrestasiAkademik::count())->toBe(0);
});

test('BinaPrestasiNonAkademikHonorImporter strictly blocks import when coach name is abnormal strip or placeholder', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    MasterFeeBinaPrestasiNonAkademik::create([
        'bpn_id' => 'bpn-001',
        'unit_id' => 'c8867c56-af7d-4fdd-a6ac-cc0fa081ed95',
        'nama_kegiatan' => 'Paduan Suara',
        'fee_pertemuan' => 175000,
        'id_organization' => $org->id,
    ]);

    $abnormalPayload = [
        [
            'bpn_id' => 'bpn-001',
            'bina_prestasi_non_akademik' => 'Paduan Suara',
            'guru_aktor_pendukung' => 'Pelatih', // Placeholder generik!
            'pelatih_id' => 'pel-002',
            'pelatih' => null,
            'unit' => 'SMA',
            'unit_id' => 'c8867c56-af7d-4fdd-a6ac-cc0fa081ed95',
            'detail_pertemuan' => [
                [
                    'monitoring_id' => 'mon-abnormal-bpn',
                    'tanggal' => '2026-08-12',
                    'approved_kepala_unit_at' => '2026-08-13 11:00:00',
                ],
            ],
        ],
    ];

    expect(fn () => BinaPrestasiNonAkademikHonorImporter::import(['is_fix_data' => true], $abnormalPayload))
        ->toThrow(\RuntimeException::class, 'Data pelatih dari WS-2 tidak valid (nama pelatih kosong atau \'-\') pada kegiatan \'Paduan Suara\' (monitoring_id: mon-abnormal-bpn)');

    expect(HonorBinaPrestasiNonAkademik::count())->toBe(0);
});

test('PendalamanMateriHonorImporter strictly blocks import when teacher name is abnormal or missing', function () {
    $org = Organization::create(['nama_organization' => 'SMP']);
    MasterFeePendalamanMateri::create([
        'pm_id' => 'pm-001',
        'unit_id' => '6bbc3367-5a2f-4290-9053-3f0049b21e34',
        'nama_kegiatan' => 'PM Matematika',
        'fee_pertemuan' => 120000,
        'id_organization' => $org->id,
    ]);

    $abnormalPayload = [
        [
            'pm_id' => 'pm-001',
            'pendalaman_materi' => 'PM Matematika',
            'guru_aktor_pendukung' => '-', // Strip
            'guru' => null,
            'pelatih' => null,
            'unit' => 'SMP',
            'unit_id' => '6bbc3367-5a2f-4290-9053-3f0049b21e34',
            'detail_pertemuan' => [
                [
                    'monitoring_id' => 'mon-abnormal-pm',
                    'tanggal' => '2026-08-15',
                    'approved_kepala_unit_at' => '2026-08-16 10:00:00',
                ],
            ],
        ],
    ];

    expect(fn () => PendalamanMateriHonorImporter::import(['is_fix_data' => true], $abnormalPayload))
        ->toThrow(\RuntimeException::class, 'Data guru/pelatih dari WS-2 tidak valid (nama kosong atau \'-\') pada kegiatan \'PM Matematika\' (monitoring_id: mon-abnormal-pm)');

    expect(HonorPendalamanMateri::count())->toBe(0);
});

test('EkskurHonorImporter strictly blocks import when coach name is abnormal strip or missing', function () {
    $org = Organization::create(['nama_organization' => 'SD']);
    Ekstrakurikuler::create([
        'ekskur_api_id' => 'ekskul-002',
        'nama_ekskul' => 'Renang',
        'fee_pertemuan' => 130000,
        'id_organization' => $org->id,
    ]);

    $abnormalPayload = [
        [
            'ekskul_id' => 'ekskul-002',
            'ekstrakurikuler' => 'Renang',
            'guru_aktor_pendukung' => '-', // Abnormal strip!
            'pelatih' => null,
            'unit' => 'SD',
            'detail_pertemuan' => [
                [
                    'monitoring_id' => 'mon-abnormal-ekskur',
                    'tanggal' => '2026-08-20',
                    'approved_kepala_unit_at' => '2026-08-21 09:00:00',
                ],
            ],
        ],
    ];

    expect(fn () => EkskurHonorImporter::import(['rows' => $abnormalPayload, 'is_fix_data' => true]))
        ->toThrow(\RuntimeException::class, 'Data pelatih dari WS-2 tidak valid (nama pelatih kosong atau \'-\') pada kegiatan \'Renang\' (monitoring_id: mon-abnormal-ekskur)');

    expect(HonorEkskur::count())->toBe(0);
});

test('FixDataWs2Job catches abnormal data exception and notifies user with danger details', function () {
    $user = User::create([
        'name' => 'Staf Keuangan',
        'email' => 'keuangan@test.com',
        'password' => bcrypt('password'),
    ]);

    $org = Organization::create(['nama_organization' => 'SMA']);
    MasterFeeBinaPrestasiAkademik::create([
        'bp_id' => 'bp-001',
        'unit_id' => 'c8867c56-af7d-4fdd-a6ac-cc0fa081ed95',
        'nama_kegiatan' => 'Olimpiade Fisika',
        'fee_pertemuan' => 150000,
        'id_organization' => $org->id,
    ]);

    Http::fake([
        '*/api/laporan-kehadiran-pelatih-bp/fix-data*' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'bp_id' => 'bp-001',
                    'bina_prestasi' => 'Olimpiade Fisika',
                    'guru_aktor_pendukung' => '-',
                    'pelatih_id' => 'pel-001',
                    'pelatih' => null,
                    'unit' => 'SMA',
                    'unit_id' => 'c8867c56-af7d-4fdd-a6ac-cc0fa081ed95',
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-fail-01',
                            'tanggal' => '2026-08-10',
                            'approved_kepala_unit_at' => '2026-08-11 10:00:00',
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $service = app(Ws2HonorFixDataService::class);
    $job = new FixDataWs2Job($user->id, [
        Ws2HonorFixDataService::CATEGORY_BP_AKADEMIK => ['mon-fail-01'],
    ]);

    $job->handle($service);

    $cached = Cache::get("ws2_sync_status_{$user->id}");
    expect($cached)->not->toBeNull()
        ->and($cached['status'])->toBe('failed')
        ->and($cached['error'])->toContain('Data pelatih dari WS-2 tidak valid');

    $notifications = $user->notifications;
    expect($notifications->count())->toBe(1);
    expect($notifications->first()->data['title'])->toBe('Penarikan Data WS-2 Mengalami Kendala');
    expect($notifications->first()->data['body'])->toContain('Data pelatih dari WS-2 tidak valid');
});
