<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    config([
        'app.ws4_client_id' => 'test-ws4-client-id',
        'app.ws4_client_secret' => 'test-ws4-client-secret',
    ]);

    foreach ([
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
    ] as $table) {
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
        $table->boolean('is_active')->default(true);
        $table->date('tanggal_kunci_design_phase')->nullable();
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_employee_ws4')->nullable();
        $table->string('employee_id')->nullable();
        $table->string('nama');
        $table->string('email')->nullable();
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
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->integer('status_approval')->default(0);
        $table->integer('status_input_project')->default(1);
        $table->dateTime('stamps_diajukan_ke_plh')->nullable();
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

    Schema::create('anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_sumber_dana')->nullable();
        $table->decimal('total_budget_line', 15, 2)->default(0);
        $table->timestamps();
    });
});

it('rejects requests without valid WS-4 API key headers', function () {
    $this->getJson('/api/hr/v1/penilaian-fase-desain')
        ->assertStatus(401)
        ->assertJson(['success' => false, 'message' => 'Unauthorized']);
});

it('returns aggregated design phase assessment per unit without raw project list', function () {
    DB::table('tahun_pelajaran')->insert([
        'id' => 1,
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $orgId = DB::table('organization')->insertGetId([
        'nama_organization' => 'SMP',
        'nama_organization_full' => 'SMP Santo Yakobus',
        'kategori' => 'pendidikan',
        'anggaran_awal' => 50000000,
        'anggaran_organization' => 45000000,
        'is_active' => true,
        'tanggal_kunci_design_phase' => '2026-06-20',
    ]);

    $response = $this->withHeaders([
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ])->getJson("/api/hr/v1/penilaian-fase-desain/{$orgId}?deadline_mode=design_lock_date");

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('meta.deadline_mode', 'design_lock_date')
        ->assertJsonPath('data.0.organization.id', $orgId)
        ->assertJsonPath('data.0.budget_plafon.plafon_awal', 50000000)
        ->assertJsonPath('data.0.budget_plafon.anggaran_organization_sekarang', 45000000)
        ->assertJsonPath('data.0.budget_plafon.persentase_perubahan_anggaran_organization', -10)
        ->assertJsonPath('data.0.budget_plafon.anggaran_organization_melebihi_plafon_awal', false);

    expect($response->json('data.0'))->not->toHaveKey('projects');
});

it('validates invalid deadline_mode query parameter', function () {
    DB::table('tahun_pelajaran')->insert([
        'id' => 1,
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $this->withHeaders([
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ])->getJson('/api/hr/v1/penilaian-fase-desain?deadline_mode=invalid_mode')
        ->assertStatus(422);
});

it('rejects uniform assessment requests without valid WS-4 API key headers', function () {
    $this->getJson('/api/hr/v1/penilaian-fase-desain-seragam/1')
        ->assertStatus(401)
        ->assertJson(['success' => false, 'message' => 'Unauthorized']);
});

it('returns uniform design phase assessment response for an organization', function () {
    $tahunId = DB::table('tahun_pelajaran')->insertGetId([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $orgId = DB::table('organization')->insertGetId([
        'nama_organization' => 'SMA',
        'nama_organization_full' => 'SMA Santo Yakobus',
        'kategori' => 'pendidikan',
        'anggaran_awal' => 1000000000,
        'anggaran_organization' => 1009300000,
        'is_active' => true,
        'tanggal_kunci_design_phase' => '2026-05-23',
    ]);

    $programId = DB::table('program_kerja')->insertGetId([
        'id_tahun_pelajaran' => $tahunId,
        'id_organization' => $orgId,
        'status_approval' => \App\Enums\StatusApproval::DIAPPROVE_PLH->value,
        'status_input_project' => \App\Enums\StatusInputProject::Utama->value,
        'stamps_diajukan_ke_plh' => '2026-05-20 14:30:00',
    ]);

    DB::table('anggaran_program_kerja')->insert([
        'id_program_kerja' => $programId,
        'id_tanggal_pelaksanaan_kegiatan' => 1,
        'total_budget_line' => 1022400000,
    ]);

    $response = $this->withHeaders([
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ])->getJson("/api/hr/v1/penilaian-fase-desain-seragam/{$orgId}");

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'nama' => 'RKT - Fase Design',
            'sistem' => 'WS1',
            'data' => [
                'kelengkapan' => [
                    'nilai' => 100,
                    'satuan' => 'Persentase',
                    'details' => [
                        ['judul' => 'Jumlah Program Selesai 1'],
                        ['judul' => 'Total Program 1'],
                    ],
                ],
                'waktu' => [
                    'nilai' => '2026-05-20',
                    'satuan' => 'Selisih',
                    'deadline' => '2026-05-23',
                    'details' => [
                        ['judul' => 'Tanggal Deadline 2026-05-23'],
                        ['judul' => 'Tanggal Submit 2026-05-20'],
                    ],
                ],
                'ketepatan' => [
                    'nilai' => 0.93,
                    'satuan' => 'Persentase',
                    'details' => [
                        ['judul' => 'Total Budget Plafon Unit Rp. 1.000.000.000'],
                        ['judul' => 'Total Yang Di Input Rp. 1.009.300.000'],
                        ['judul' => 'Selisih Rp. 9.300.000'],
                    ],
                ],
            ],
        ]);

    // Flexible filter by unit name and tahun_pelajaran string
    $this->withHeaders([
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ])->getJson('/api/hr/v1/penilaian-fase-desain-seragam/sma?tahun_pelajaran=2026/2027')
        ->assertOk()
        ->assertJsonPath('data.ketepatan.nilai', 0.93);

    // Flexible filter via query parameters
    $this->withHeaders([
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ])->getJson('/api/hr/v1/penilaian-fase-desain-seragam?organization=SMA&tahun_pelajaran_id=2026/2027')
        ->assertOk()
        ->assertJsonPath('data.ketepatan.nilai', 0.93);
});

it('returns 422 on uniform assessment when organization parameter is omitted', function () {
    $this->withHeaders([
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ])->getJson('/api/hr/v1/penilaian-fase-desain-seragam')
        ->assertStatus(422)
        ->assertJson([
            'success' => false,
            'message' => 'Parameter unit/organisasi wajib diisi.',
        ]);
});

it('returns 404 on uniform assessment when organization is not found', function () {
    DB::table('tahun_pelajaran')->insert([
        'id' => 1,
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $this->withHeaders([
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ])->getJson('/api/hr/v1/penilaian-fase-desain-seragam/999999')
        ->assertStatus(404)
        ->assertJson([
            'success' => false,
            'message' => 'Organisasi tidak ditemukan.',
        ]);
});

it('validates invalid deadline_mode query parameter on uniform endpoint', function () {
    DB::table('tahun_pelajaran')->insert([
        'id' => 1,
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $this->withHeaders([
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ])->getJson('/api/hr/v1/penilaian-fase-desain-seragam/1?deadline_mode=invalid_mode')
        ->assertStatus(422);
});
