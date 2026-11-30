<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    config([
        'app.ws4_client_id' => 'test-ws4-client-id',
        'app.ws4_client_secret' => 'test-ws4-client-secret',
    ]);

    foreach (['activity_log', 'program_kerja_investasi', 'anggaran_program_kerja', 'sumber_danas', 'program_kerja', 'kepala_unit', 'employee', 'organization', 'tahun_pelajaran'] as $table) {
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
