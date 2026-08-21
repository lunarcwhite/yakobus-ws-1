<?php

use App\Models\BranchKelas;
use App\Models\Ekstrakurikuler;
use App\Models\EkstrakurikulerWs4;
use App\Models\Employee;
use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorEkskur;
use App\Models\MasterFeeBinaPrestasiAkademik;
use App\Models\MasterFeeBinaPrestasiNonAkademik;
use App\Models\MppTeacherAssignment;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Model::unguard();

    config([
        'app.ws4_url' => 'https://hr-test.test/api',
        'app.ws4_client_id' => 'test-ws4-client-id',
        'app.ws4_client_secret' => 'test-ws4-client-secret',
        'app.ws2_url' => 'https://ekskur-test.test/api',
        'app.ws2_api_key' => 'test-ws2-api-key',
    ]);

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->nullable();
            $table->string('nama_organization_full')->nullable();
            $table->string('kategori')->nullable();
            $table->decimal('anggaran_organization', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->integer('status_input_project')->nullable();
            $table->string('status_approval_proker')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('nama')->nullable();
            $table->string('job_position')->nullable();
            $table->string('job_level')->nullable();
            $table->string('mobile_phone')->nullable();
            $table->string('email')->nullable();
            $table->string('unit')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('ekstrakurikulers')) {
        Schema::create('ekstrakurikulers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('ekskur_api_id')->nullable();
            $table->string('nama_ekskul')->nullable();
            $table->string('kategori')->nullable();
            $table->boolean('is_wajib')->nullable();
            $table->boolean('is_pilihan_1')->nullable();
            $table->boolean('is_pilihan_2')->nullable();
            $table->string('tempat_pelaksanaan')->nullable();
            $table->integer('kuota')->nullable();
            $table->integer('minimal_kuota')->nullable();
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->nullable();
            $table->decimal('fee_pertemuan', 15, 2)->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('proker_is_ekskurs')) {
        Schema::create('proker_is_ekskurs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('branch_kelas')) {
        Schema::create('branch_kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_branch')->nullable();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kelas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('mpp_teacher_assignments')) {
        Schema::create('mpp_teacher_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->integer('school_year_id')->nullable();
            $table->integer('employee_id')->nullable();
            $table->string('employee_name')->nullable();
            $table->integer('job_position_id')->nullable();
            $table->string('job_position_name')->nullable();
            $table->boolean('is_vacant')->default(false);
            $table->string('employee_main_branch')->nullable();
            $table->integer('employee_main_branch_id')->nullable();
            $table->json('mpp_structurals')->nullable();
            $table->json('mpp_pickets')->nullable();
            $table->json('mpp_non_teachers')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('ekstrakurikuler_ws4')) {
        Schema::create('ekstrakurikuler_ws4', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('extracurricular_id')->nullable();
            $table->string('extracurricular_name')->nullable();
            $table->integer('total_class')->default(0);
            $table->integer('school_year_id')->nullable();
            $table->string('employee_id')->nullable();
            $table->string('employee_name')->nullable();
            $table->string('position')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('master_fee_bina_prestasi_akademik')) {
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
    }

    if (!Schema::hasTable('master_fee_bina_prestasi_non_akademik')) {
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
    }

    if (!Schema::hasTable('honor')) {
        Schema::create('honor', function (Blueprint $table) {
            $table->id();
            $table->string('monitoring_id')->nullable();
            $table->integer('bulan')->nullable();
            $table->string('ekstrakurikuler')->nullable();
            $table->string('nama_program_api')->nullable();
            $table->string('guru_pendukung_api')->nullable();
            $table->date('tanggal_pertemuan')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('unit')->nullable();
            $table->decimal('fee', 15, 2)->default(0);
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('link_absensi')->nullable();
            $table->string('api_approval_status')->nullable();
            $table->text('catatan_reject_api')->nullable();
            $table->string('pelatih_id')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('honor_bina_prestasi_akademik')) {
        Schema::create('honor_bina_prestasi_akademik', function (Blueprint $table) {
            $table->id();
            $table->string('monitoring_id')->nullable();
            $table->string('bp_id')->nullable();
            $table->string('bp_kelas_id')->nullable();
            $table->string('unit_api_id')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('pelatih_id')->nullable();
            $table->string('nama_pelatih')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->string('nama_kelas')->nullable();
            $table->date('tanggal_pertemuan')->nullable();
            $table->integer('bulan')->nullable();
            $table->decimal('fee', 15, 2)->default(0);
            $table->string('link_absensi')->nullable();
            $table->string('api_approval_status')->nullable();
            $table->text('catatan_reject_api')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('honor_bina_prestasi_non_akademik')) {
        Schema::create('honor_bina_prestasi_non_akademik', function (Blueprint $table) {
            $table->id();
            $table->string('monitoring_id')->nullable();
            $table->string('bpn_id')->nullable();
            $table->string('bpn_kelas_id')->nullable();
            $table->string('unit_api_id')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('pelatih_id')->nullable();
            $table->string('nama_pelatih')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->string('nama_kelas')->nullable();
            $table->date('tanggal_pertemuan')->nullable();
            $table->integer('bulan')->nullable();
            $table->decimal('fee', 15, 2)->default(0);
            $table->string('link_absensi')->nullable();
            $table->string('api_approval_status')->nullable();
            $table->text('catatan_reject_api')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_honors')) {
        Schema::create('pengajuan_honors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('honorable_id')->nullable();
            $table->string('honorable_type')->nullable();
            $table->integer('bulan')->nullable();
            $table->integer('tahun')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_employee')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('unit')->nullable();
            $table->string('kegiatan')->nullable();
            $table->decimal('fee', 15, 2)->default(0);
            $table->boolean('transport')->default(false);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->integer('status_approval')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('approved_ku_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->text('catatan')->nullable();
            $table->string('source')->nullable();
            $table->date('tanggal')->nullable();
            $table->timestamps();
        });
    }

    // Clean tables for each test
    Organization::query()->delete();
    ProgramKerja::query()->delete();
    Employee::query()->delete();
    Ekstrakurikuler::query()->delete();
    BranchKelas::query()->delete();
    MppTeacherAssignment::query()->delete();
    EkstrakurikulerWs4::query()->delete();
    MasterFeeBinaPrestasiAkademik::query()->delete();
    MasterFeeBinaPrestasiNonAkademik::query()->delete();
    HonorEkskur::query()->delete();
    HonorBinaPrestasiAkademik::query()->delete();
    HonorBinaPrestasiNonAkademik::query()->delete();
    PengajuanHonor::query()->delete();

    TahunPelajaran::updateOrCreate(['tahun_pelajaran' => '2026/2027'], ['is_active' => true]);
});

// ==========================================
// 1. WS-4 Security & Authentication Tests
// ==========================================

test('WS-4 webhook rejects requests without authentication headers', function () {
    $response = $this->postJson('/api/webhooks/ws4/employees');

    $response->assertStatus(401)
        ->assertJson([
            'success' => false,
            'message' => 'Unauthorized',
        ]);
});

test('WS-4 webhook rejects requests with invalid client secret', function () {
    $response = $this->postJson('/api/webhooks/ws4/employees', [], [
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'wrong-secret',
    ]);

    $response->assertStatus(401)
        ->assertJson([
            'success' => false,
            'message' => 'Unauthorized',
        ]);
});

// ==========================================
// 2. WS-2 Security & Authentication Tests
// ==========================================

test('WS-2 webhook rejects requests without API Key', function () {
    $response = $this->postJson('/api/webhooks/ws2/master-ekskur');

    $response->assertStatus(401)
        ->assertJson([
            'success' => false,
            'message' => 'Unauthorized',
        ]);
});

test('WS-2 webhook rejects requests with invalid API Key', function () {
    $response = $this->postJson('/api/webhooks/ws2/master-ekskur', [], [
        'X-API-Key' => 'wrong-api-key',
    ]);

    $response->assertStatus(401)
        ->assertJson([
            'success' => false,
            'message' => 'Unauthorized',
        ]);
});

// ==========================================
// 3. WS-4 Validation & Entity Dispatch Tests
// ==========================================

test('WS-4 webhook returns 422 when entity is missing', function () {
    $response = $this->postJson('/api/webhooks/ws4/sync', [], [
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
            'source' => 'ws4',
        ]);
});

test('WS-4 webhook returns 422 when entity is unknown', function () {
    $response = $this->postJson('/api/webhooks/ws4/unknown-entity', [], [
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
            'source' => 'ws4',
        ]);
});

test('WS-4 webhook triggers employees sync successfully', function () {
    Http::fake([
        'https://hr-test.test/api/employees/all' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'employee_code' => 'EMP001',
                    'full_name' => 'Budi Santoso',
                    'main_job_position' => 'Guru',
                    'main_job_level' => 'Staff',
                    'mobile_phone' => '08123456789',
                    'email' => 'budi@test.com',
                    'main_branch' => 'SMA',
                ],
            ],
        ], 200),
    ]);

    $response = $this->postJson('/api/webhooks/ws4/employees', [], [
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'source' => 'ws4',
            'entity' => 'employees',
            'result' => [
                'success' => true,
                'synced' => 1,
            ],
        ]);

    $this->assertDatabaseHas('employee', [
        'employee_id' => 'EMP001',
        'nama' => 'Budi Santoso',
    ]);
});

test('WS-4 webhook triggers organizations sync successfully via payload', function () {
    Http::fake([
        'https://hr-test.test/api/branches' => Http::response([
            'status' => 'success',
            'data' => [
                ['unit_name' => 'SMP'],
            ],
        ], 200),
    ]);

    $response = $this->postJson('/api/webhooks/ws4/sync', [
        'entity' => 'organizations',
    ], [
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'source' => 'ws4',
            'entity' => 'organizations',
            'result' => [
                'success' => true,
                'synced' => 1,
            ],
        ]);

    $this->assertDatabaseHas('organization', [
        'nama_organization' => 'SMP',
    ]);
});

test('WS-4 webhook triggers branch-kelas sync successfully', function () {
    Http::fake([
        'https://hr-test.test/api/job-structurals*' => Http::response([
            'status' => 'success',
            'data' => [
                ['name' => 'WALI KELAS 1-A'],
            ],
        ], 200),
    ]);

    $response = $this->postJson('/api/webhooks/ws4/branch-kelas', [], [
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'source' => 'ws4',
            'entity' => 'branch-kelas',
            'result' => [
                'success' => true,
                'synced' => 1,
            ],
        ]);

    $this->assertDatabaseHas('branch_kelas', [
        'nama_branch' => '1-A',
    ]);
});

test('WS-4 webhook triggers mpp-assignments sync successfully', function () {
    foreach (['TK', 'SD', 'SMP', 'SMA'] as $unit) {
        Organization::create(['nama_organization' => $unit, 'is_active' => true]);
    }

    Http::fake([
        'https://hr-test.test/api/mpp-teacher-assigments*' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'employee_id' => 101,
                    'employee_name' => 'Pak Guru',
                    'job_position_id' => 1,
                    'job_position_name' => 'Guru Tetap',
                    'school_year_id' => 2,
                    'is_vacant' => false,
                    'employee_main_branch' => 'SMA',
                    'employee_main_branch_id' => 1,
                ],
            ],
        ], 200),
    ]);

    $response = $this->postJson('/api/webhooks/ws4/mpp-assignments', [], [
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'source' => 'ws4',
            'entity' => 'mpp-assignments',
            'result' => [
                'success' => true,
            ],
        ]);

    $this->assertDatabaseHas('mpp_teacher_assignments', [
        'employee_id' => 101,
        'employee_name' => 'Pak Guru',
    ]);
});

test('WS-4 webhook triggers ekskur (ws4) sync successfully', function () {
    foreach (['TK', 'SD', 'SMP', 'SMA'] as $unit) {
        Organization::create(['nama_organization' => $unit, 'is_active' => true]);
    }

    Http::fake([
        'https://hr-test.test/api/class-extracurriculars*' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'extracurricular_id' => 55,
                    'total_class' => 2,
                ],
            ],
        ], 200),
        'https://hr-test.test/api/extracurricular-coaches*' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'extracurricular_id' => 55,
                    'extracurricular_name' => 'Robotik',
                    'employee_id' => 'EMP99',
                    'employee_name' => 'Bambang',
                    'position' => 'Pembina',
                ],
            ],
        ], 200),
    ]);

    $response = $this->postJson('/api/webhooks/ws4/ekskur', [], [
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'source' => 'ws4',
            'entity' => 'ekskur',
            'result' => [
                'success' => true,
            ],
        ]);

    $this->assertDatabaseHas('ekstrakurikuler_ws4', [
        'extracurricular_id' => 55,
        'extracurricular_name' => 'Robotik',
    ]);
});

test('WS-4 webhook triggers all sync successfully', function () {
    foreach (['TK', 'SD', 'SMP', 'SMA'] as $unit) {
        Organization::create(['nama_organization' => $unit, 'is_active' => true]);
    }

    Http::fake([
        'https://hr-test.test/api/employees/all' => Http::response(['status' => 'success', 'data' => []], 200),
        'https://hr-test.test/api/branches' => Http::response(['status' => 'success', 'data' => []], 200),
        'https://hr-test.test/api/job-structurals*' => Http::response(['status' => 'success', 'data' => []], 200),
        'https://hr-test.test/api/mpp-teacher-assigments*' => Http::response(['status' => 'success', 'data' => []], 200),
        'https://hr-test.test/api/class-extracurriculars*' => Http::response(['status' => 'success', 'data' => []], 200),
        'https://hr-test.test/api/extracurricular-coaches*' => Http::response(['status' => 'success', 'data' => []], 200),
    ]);

    $response = $this->postJson('/api/webhooks/ws4/all', [], [
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'source' => 'ws4',
            'entity' => 'all',
        ]);
});

// ==========================================
// 4. WS-2 Validation & Entity Dispatch Tests
// ==========================================

test('WS-2 webhook returns 422 when entity is missing', function () {
    $response = $this->postJson('/api/webhooks/ws2/sync', [], [
        'X-API-Key' => 'test-ws2-api-key',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
            'source' => 'ws2',
        ]);
});

test('WS-2 webhook returns 422 when entity is unknown', function () {
    $response = $this->postJson('/api/webhooks/ws2/invalid-entity', [], [
        'X-API-Key' => 'test-ws2-api-key',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
            'source' => 'ws2',
        ]);
});

test('WS-2 webhook triggers master-ekskur sync successfully', function () {
    Organization::create([
        'nama_organization' => 'SMA',
        'is_active' => true,
    ]);

    Http::fake([
        'https://ekskur-test.test/api/master-ekskur' => Http::response([
            'data' => [
                [
                    'id' => 'ekskur-uuid-1',
                    'nama_ekskul' => 'Basket',
                    'kategori' => 'Olahraga',
                    'is_active' => true,
                    'unit' => ['nama' => 'SMA'],
                ],
            ],
        ], 200),
    ]);

    $response = $this->postJson('/api/webhooks/ws2/master-ekskur', [], [
        'X-API-Key' => 'test-ws2-api-key',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'source' => 'ws2',
            'entity' => 'master-ekskur',
            'result' => [
                'success' => true,
                'synced' => 1,
            ],
        ]);

    $this->assertDatabaseHas('ekstrakurikulers', [
        'ekskur_api_id' => 'ekskur-uuid-1',
        'nama_ekskul' => 'Basket',
    ]);
});

test('WS-2 webhook triggers master-binpres sync successfully', function () {
    Http::fake([
        'https://ekskur-test.test/api/master-binpres' => Http::response([
            'data' => [
                [
                    'id' => 'bp-uuid-1',
                    'unit_id' => '1',
                    'nama_bp' => 'Olimpiade Matematika',
                    'is_active' => true,
                    'unit' => ['nama' => 'SMA'],
                ],
            ],
        ], 200),
        'https://ekskur-test.test/api/ws1/units' => Http::response([
            'data' => [
                ['id' => '1', 'name' => 'SMA'],
            ],
        ], 200),
    ]);

    $response = $this->postJson('/api/webhooks/ws2/master-binpres', [], [
        'X-API-Key' => 'test-ws2-api-key',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'source' => 'ws2',
            'entity' => 'master-binpres',
            'result' => [
                'success' => true,
                'synced' => 1,
            ],
        ]);

    $this->assertDatabaseHas('master_fee_bina_prestasi_akademik', [
        'bp_id' => 'bp-uuid-1',
        'nama_kegiatan' => 'Olimpiade Matematika',
    ]);
});

test('WS-2 webhook triggers master-bpn sync successfully', function () {
    Http::fake([
        'https://ekskur-test.test/api/master-bpn' => Http::response([
            'data' => [
                [
                    'id' => 'bpn-uuid-1',
                    'unit_id' => '1',
                    'nama_bp' => 'Band Non Akademik',
                    'is_active' => true,
                    'unit' => ['nama' => 'SMA'],
                ],
            ],
        ], 200),
        'https://ekskur-test.test/api/ws1/units' => Http::response([
            'data' => [
                ['id' => '1', 'name' => 'SMA'],
            ],
        ], 200),
    ]);

    $response = $this->postJson('/api/webhooks/ws2/master-bpn', [], [
        'X-API-Key' => 'test-ws2-api-key',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'source' => 'ws2',
            'entity' => 'master-bpn',
            'result' => [
                'success' => true,
                'synced' => 1,
            ],
        ]);

    $this->assertDatabaseHas('master_fee_bina_prestasi_non_akademik', [
        'bpn_id' => 'bpn-uuid-1',
        'nama_kegiatan' => 'Band Non Akademik',
    ]);
});

test('WS-2 webhook triggers kehadiran-ekskur sync successfully', function () {
    $tp = TahunPelajaran::first();
    $org = Organization::create([
        'nama_organization' => 'SMA',
        'is_active' => true,
    ]);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Program Ekskul SMA',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    Ekstrakurikuler::create([
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'ekskur_api_id' => 'ekskul-123',
        'nama_ekskul' => 'Futsal',
        'fee_pertemuan' => 150000.00,
        'is_active' => true,
    ]);

    Http::fake([
        'https://ekskur-test.test/api/laporan-kehadiran-pelatih*' => Http::response([
            'data' => [
                [
                    'ekskul_id' => 'ekskul-123',
                    'ekstrakurikuler' => 'Futsal',
                    'guru_aktor_pendukung' => 'Coach Anton',
                    'unit' => 'SMA',
                    'pelatih' => [
                        'id' => 'PEL-01',
                        'transport' => true,
                    ],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-001',
                            'tanggal' => '2026-08-10',
                            'approval_status' => 'approved',
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $response = $this->postJson('/api/webhooks/ws2/kehadiran-ekskur', [
        'bulan' => 8,
        'tahun' => 2026,
    ], [
        'X-API-Key' => 'test-ws2-api-key',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'source' => 'ws2',
            'entity' => 'kehadiran-ekskur',
            'result' => [
                'success' => true,
                'synced' => 1,
            ],
        ]);

    $this->assertDatabaseHas('honor', [
        'monitoring_id' => 'mon-001',
        'ekstrakurikuler' => 'Futsal',
    ]);
});

test('WS-2 webhook triggers all sync successfully', function () {
    Http::fake([
        'https://ekskur-test.test/api/master-ekskur' => Http::response(['data' => []], 200),
        'https://ekskur-test.test/api/master-binpres' => Http::response(['data' => []], 200),
        'https://ekskur-test.test/api/master-bpn' => Http::response(['data' => []], 200),
        'https://ekskur-test.test/api/ws1/units' => Http::response(['data' => []], 200),
        'https://ekskur-test.test/api/laporan-kehadiran-pelatih*' => Http::response(['data' => []], 200),
        'https://ekskur-test.test/api/bina-prestasi/laporan-kehadiran-pelatih*' => Http::response(['data' => []], 200),
        'https://ekskur-test.test/api/bina-prestasi-non-akademik/laporan-kehadiran-pelatih*' => Http::response(['data' => []], 200),
    ]);

    $response = $this->postJson('/api/webhooks/ws2/all', [], [
        'X-API-Key' => 'test-ws2-api-key',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'source' => 'ws2',
            'entity' => 'all',
        ]);
});
