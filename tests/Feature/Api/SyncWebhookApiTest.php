<?php

use App\Models\BranchKelas;
use App\Models\Ekstrakurikuler;
use App\Models\EkstrakurikulerWs4;
use App\Models\Employee;
use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorEkskur;
use App\Models\HonorPendalamanMateri;
use App\Models\MasterFeeBinaPrestasiAkademik;
use App\Models\MasterFeeBinaPrestasiNonAkademik;
use App\Models\MasterFeePendalamanMateri;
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
            $table->unsignedBigInteger('id_employee_ws4')->nullable();
            $table->string('employee_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('nama')->nullable();
            $table->string('job_position')->nullable();
            $table->string('job_level')->nullable();
            $table->string('mobile_phone')->nullable();
            $table->string('email')->nullable();
            $table->string('unit')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('employment_status')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee_organization')) {
        Schema::create('employee_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee_positions')) {
        Schema::create('employee_positions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee')->index();
            $table->unsignedBigInteger('ws4_position_id')->nullable()->index();
            $table->unsignedBigInteger('job_position_id')->nullable();
            $table->string('job_code')->nullable();
            $table->string('job_name')->nullable();
            $table->string('job_type')->nullable();
            $table->unsignedBigInteger('job_level_id')->nullable();
            $table->string('job_level_name')->nullable();
            $table->unsignedBigInteger('school_year_id')->nullable();
            $table->string('school_year_name')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('branch_name')->nullable();
            $table->string('mpp_status')->nullable();
            $table->string('status')->default('Aktif');
            $table->string('definitive_status')->nullable();
            $table->string('direct_supervisor')->nullable();
            $table->string('appointment_base')->nullable();
            $table->string('sk_document_no')->nullable();
            $table->string('change_reason')->nullable();
            $table->integer('assignment_percentage')->default(100);
            $table->boolean('is_additional')->default(false);
            $table->date('effective_start')->nullable();
            $table->date('effective_end')->nullable();
            $table->text('position_notes')->nullable();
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
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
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
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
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
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('master_fee_pendalaman_materi')) {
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
    }

    if (!Schema::hasTable('master_fee_bimbingan_khusus')) {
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
    }

    if (!Schema::hasTable('honor_pendalaman_materi')) {
        Schema::create('honor_pendalaman_materi', function (Blueprint $table) {
            $table->id();
            $table->string('monitoring_id')->nullable();
            $table->string('pm_id')->nullable();
            $table->string('pm_kelas_id')->nullable();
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
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('honor_bimbingan_khusus')) {
        Schema::create('honor_bimbingan_khusus', function (Blueprint $table) {
            $table->id();
            $table->string('monitoring_id')->nullable();
            $table->string('binsus_id')->nullable();
            $table->string('binsus_kelas_id')->nullable();
            $table->string('unit_api_id')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('pelatih_id')->nullable();
            $table->string('nama_pelatih')->nullable();
            $table->string('jenis_pelatih')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->string('nama_kelas')->nullable();
            $table->date('tanggal_pertemuan')->nullable();
            $table->integer('bulan')->nullable();
            $table->decimal('fee', 15, 2)->default(0);
            $table->string('link_absensi')->nullable();
            $table->string('api_approval_status')->nullable();
            $table->text('catatan_reject_api')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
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
            $table->boolean('is_alternate')->nullable();
            $table->string('jenis_pelatih')->nullable();
            $table->date('tanggal')->nullable();
            $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
            $table->timestamps();
        });
    }

    // Clean tables for each test
    Organization::query()->delete();
    ProgramKerja::query()->delete();
    Employee::query()->delete();
    \App\Models\EmployeePosition::query()->delete();
    \Illuminate\Support\Facades\DB::table('employee_organization')->delete();
    Ekstrakurikuler::query()->delete();
    BranchKelas::query()->delete();
    MppTeacherAssignment::query()->delete();
    EkstrakurikulerWs4::query()->delete();
    MasterFeeBinaPrestasiAkademik::query()->delete();
    MasterFeeBinaPrestasiNonAkademik::query()->delete();
    MasterFeePendalamanMateri::query()->delete();
    HonorEkskur::query()->delete();
    HonorBinaPrestasiAkademik::query()->delete();
    HonorBinaPrestasiNonAkademik::query()->delete();
    HonorPendalamanMateri::query()->delete();
    \App\Models\HonorBimbinganKhusus::query()->delete();
    \App\Models\MasterFeeBimbinganKhusus::query()->delete();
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
                    'id' => 127,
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
        'id_employee_ws4' => 127,
        'employee_id' => 'EMP001',
        'nama' => 'Budi Santoso',
        'is_active' => true,
    ]);
});

test('WS-4 webhook employee sync stores id_employee_ws4 and uses it as fallback when employee_code is null without overwriting', function () {
    Http::fake([
        'https://hr-test.test/api/employees/all' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'id' => 337,
                    'employee_code' => null,
                    'full_name' => 'Aditio Rizkiawan Ortega',
                    'main_job_position' => null,
                    'main_job_level' => null,
                    'mobile_phone' => '089660666261',
                    'email' => 'ortegajr52@gmail.com',
                    'main_branch' => 'SMP',
                    'employment_status' => 'PKS',
                ],
                [
                    'id' => 269,
                    'employee_code' => null,
                    'full_name' => 'ADITYA ALFATHIR RASYA',
                    'main_job_position' => null,
                    'main_job_level' => null,
                    'mobile_phone' => '089670259307',
                    'email' => 'alfathirasya18@gmail.com',
                    'main_branch' => 'SMP',
                    'employment_status' => 'PKS',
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
            'result' => [
                'success' => true,
                'synced' => 2,
            ],
        ]);

    // Both records must exist separately with their distinct WS-4 IDs
    $this->assertDatabaseHas('employee', [
        'id_employee_ws4' => 337,
        'employee_id' => '337',
        'nama' => 'Aditio Rizkiawan Ortega',
        'is_active' => true,
        'employment_status' => 'PKS',
    ]);

    $this->assertDatabaseHas('employee', [
        'id_employee_ws4' => 269,
        'employee_id' => '269',
        'nama' => 'ADITYA ALFATHIR RASYA',
        'is_active' => true,
        'employment_status' => 'PKS',
    ]);

    expect(Employee::count())->toBe(2);
});

test('WS-4 webhook employee sync attaches multi-unit branch assignments to employee_organization pivot', function () {
    $orgYayasan = Organization::create(['nama_organization' => 'YAYASAN', 'nama_organization_full' => 'Yayasan Santo Yakobus']);
    $orgSmp = Organization::create(['nama_organization' => 'SMP', 'nama_organization_full' => 'SMP Santo Yakobus']);

    Http::fake([
        'https://hr-test.test/api/employees/all' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'id' => 127,
                    'employee_code' => '2011023',
                    'full_name' => 'ABDUL LATIF',
                    'main_branch' => 'YAYASAN',
                    'branch_assignments' => [
                        [
                            'id' => 140,
                            'branch_id' => 6,
                            'branch_name' => 'YAYASAN',
                            'is_primary' => 1,
                        ],
                        [
                            'id' => 141,
                            'branch_id' => 3,
                            'branch_name' => 'SMP',
                            'is_primary' => 0,
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $response = $this->postJson('/api/webhooks/ws4/employees', [], [
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ]);

    $response->assertStatus(200);

    $employee = Employee::where('id_employee_ws4', 127)->first();
    expect($employee)->not->toBeNull();
    expect($employee->organizations->pluck('id')->toArray())
        ->toContain($orgYayasan->id)
        ->toContain($orgSmp->id);
});

test('WS-4 webhook employee sync stores and synchronizes employee positions', function () {
    Http::fake([
        'https://hr-test.test/api/employees/all' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'id' => 127,
                    'employee_code' => '2011023',
                    'full_name' => 'ABDUL LATIF',
                    'main_branch' => 'YAYASAN',
                    'positions' => [
                        [
                            'id' => 200,
                            'job_position_id' => 17,
                            'job_name' => 'SATPAM',
                            'job_type' => 'Struktural',
                            'job_level_id' => 2,
                            'job_level_name' => 'KARYAWAN BIASA',
                            'branch_name' => 'YAYASAN',
                            'mpp_status' => 'Belum Approve',
                            'status' => 'Aktif',
                            'assignment_percentage' => 100,
                            'is_additional' => 0,
                        ],
                        [
                            'id' => 201,
                            'job_position_id' => 17,
                            'job_name' => 'KOORDINATOR SECURITY',
                            'job_type' => 'Tugas Tambahan',
                            'job_level_id' => 3,
                            'job_level_name' => 'KOORDINATOR',
                            'branch_name' => 'SMP',
                            'mpp_status' => 'Sudah Approve',
                            'status' => 'Aktif',
                            'assignment_percentage' => 50,
                            'is_additional' => 1,
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $response = $this->postJson('/api/webhooks/ws4/employees', [], [
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ]);

    $response->assertStatus(200);

    $employee = Employee::where('id_employee_ws4', 127)->first();
    expect($employee)->not->toBeNull();
    expect($employee->positions)->toHaveCount(2);

    $this->assertDatabaseHas('employee_positions', [
        'id_employee' => $employee->id,
        'ws4_position_id' => 200,
        'job_name' => 'SATPAM',
        'job_type' => 'Struktural',
        'is_additional' => false,
    ]);

    $this->assertDatabaseHas('employee_positions', [
        'id_employee' => $employee->id,
        'ws4_position_id' => 201,
        'job_name' => 'KOORDINATOR SECURITY',
        'job_type' => 'Tugas Tambahan',
        'is_additional' => true,
    ]);

    // Test model relations
    expect($employee->structuralPositions)->toHaveCount(1);
    expect($employee->additionalPositions)->toHaveCount(1);
});

test('WS-4 webhook employee sync prunes removed positions on subsequent sync', function () {
    Http::fake([
        'https://hr-test.test/api/employees/all' => Http::sequence()
            ->push([
                'status' => 'success',
                'data' => [
                    [
                        'id' => 127,
                        'employee_code' => '2011023',
                        'full_name' => 'ABDUL LATIF',
                        'positions' => [
                            ['id' => 200, 'job_name' => 'SATPAM', 'is_additional' => 0],
                            ['id' => 201, 'job_name' => 'KOORDINATOR', 'is_additional' => 1],
                        ],
                    ],
                ],
            ], 200)
            ->push([
                'status' => 'success',
                'data' => [
                    [
                        'id' => 127,
                        'employee_code' => '2011023',
                        'full_name' => 'ABDUL LATIF',
                        'positions' => [
                            ['id' => 200, 'job_name' => 'SATPAM', 'is_additional' => 0],
                        ],
                    ],
                ],
            ], 200),
    ]);

    // Initial sync with 2 positions
    $this->postJson('/api/webhooks/ws4/employees', [], [
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ]);

    $employee = Employee::where('id_employee_ws4', 127)->first();
    expect($employee->positions)->toHaveCount(2);

    // Second sync where position 201 was removed in HR
    $this->postJson('/api/webhooks/ws4/employees', [], [
        'X-YKBS-CLIENT-ID' => 'test-ws4-client-id',
        'X-YKBS-CLIENT-SECRET' => 'test-ws4-client-secret',
    ]);

    $employee->refresh();
    $employee->unsetRelation('positions');
    expect($employee->positions)->toHaveCount(1);
    $this->assertDatabaseMissing('employee_positions', [
        'ws4_position_id' => 201,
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
                            'approved_kepala_unit_at' => '2026-08-10 10:00:00',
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

test('WS-2 webhook triggers master-pm sync successfully', function () {
    Http::fake([
        'https://ekskur-test.test/api/master-pm' => Http::response([
            'data' => [
                [
                    'id' => 'pm-uuid-1',
                    'unit_id' => '1',
                    'nama_pm' => 'Pendalaman Materi Fisika SMA',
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

    $response = $this->postJson('/api/webhooks/ws2/master-pm', [], [
        'X-API-Key' => 'test-ws2-api-key',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'source' => 'ws2',
            'entity' => 'master-pm',
            'result' => [
                'success' => true,
                'synced' => 1,
            ],
        ]);

    $this->assertDatabaseHas('master_fee_pendalaman_materi', [
        'pm_id' => 'pm-uuid-1',
        'nama_kegiatan' => 'Pendalaman Materi Fisika SMA',
    ]);
});

test('WS-2 webhook triggers master-binsus sync successfully', function () {
    Http::fake([
        'https://ekskur-test.test/api/master-binsus' => Http::response([
            'data' => [
                [
                    'id' => 'binsus-uuid-1',
                    'nama_binsus' => 'Bimbingan Khusus Fisika SMA',
                    'is_active' => true,
                    'unit' => ['id' => 'unit-sma', 'nama' => 'SMA'],
                ],
            ],
        ], 200),
        'https://ekskur-test.test/api/ws1/units' => Http::response([
            'data' => [
                ['id' => 'unit-sma', 'name' => 'SMA'],
            ],
        ], 200),
    ]);

    $response = $this->postJson('/api/webhooks/ws2/master-binsus', [], [
        'X-API-Key' => 'test-ws2-api-key',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'source' => 'ws2',
            'entity' => 'master-binsus',
            'result' => [
                'success' => true,
                'synced' => 1,
            ],
        ]);

    $this->assertDatabaseHas('master_fee_bimbingan_khusus', [
        'binsus_id' => 'binsus-uuid-1',
        'unit_id' => 'unit-sma',
        'nama_kegiatan' => 'Bimbingan Khusus Fisika SMA',
    ]);
});

test('WS-2 webhook triggers kehadiran-pm sync successfully', function () {
    $org = Organization::create([
        'nama_organization' => 'SMA',
        'is_active' => true,
    ]);

    MasterFeePendalamanMateri::create([
        'pm_id' => 'pm-uuid-1',
        'unit_id' => '1',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'Pendalaman Materi Kimia',
        'fee_pertemuan' => 175000,
        'is_active' => true,
    ]);

    Http::fake([
        'https://ekskur-test.test/api/laporan-kehadiran-guru-pm*' => Http::response([
            'data' => [
                [
                    'pm_id' => 'pm-uuid-1',
                    'pm_kelas_id' => 'pm-kelas-1',
                    'nama_kegiatan' => 'Pendalaman Materi Kimia',
                    'nama_kelas' => 'Kelas XII IPA',
                    'unit' => [
                        'id' => '1',
                        'name' => 'SMA',
                    ],
                    'guru' => [
                        [
                            'pelatih_id' => 'GURU-PM-01',
                            'nama_pelatih' => 'BU SITI',
                            'transport' => true,
                        ],
                    ],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-pm-001',
                            'tanggal' => '2026-08-15',
                            'approval_status' => 'approved',
                            'approved_kepala_unit_at' => '2026-08-15 10:00:00',
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $response = $this->postJson('/api/webhooks/ws2/kehadiran-pm', [], [
        'X-API-Key' => 'test-ws2-api-key',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'source' => 'ws2',
            'entity' => 'kehadiran-pm',
            'result' => [
                'success' => true,
                'synced' => 1,
            ],
        ]);

    $this->assertDatabaseHas('honor_pendalaman_materi', [
        'monitoring_id' => 'mon-pm-001',
        'nama_pelatih' => 'BU SITI',
    ]);
});

test('WS-2 webhook triggers kehadiran-binsus sync successfully', function () {
    $org = Organization::create([
        'nama_organization' => 'SMA',
        'is_active' => true,
    ]);

    \App\Models\MasterFeeBimbinganKhusus::create([
        'binsus_id' => 'binsus-uuid-1',
        'unit_id' => '1',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'Bimbingan Khusus Fisika',
        'fee_pertemuan' => 175000,
        'is_active' => true,
    ]);

    Http::fake([
        'https://ekskur-test.test/api/laporan-kehadiran-guru-binsus*' => Http::response([
            'data' => [
                [
                    'binsus_id' => 'binsus-uuid-1',
                    'binsus_kelas_id' => 'bk-kelas-1',
                    'nama_binsus' => 'Bimbingan Khusus Fisika',
                    'nama_kelas' => 'Kelas XII IPA',
                    'unit' => 'SMA',
                    'guru_id' => 'GURU-BINSUS-01',
                    'guru' => [
                        'nama_guru' => 'BU SITI',
                        'jenis' => 'Internal',
                        'transport' => true,
                        'is_alternate' => false,
                    ],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-binsus-001',
                            'tanggal' => '2026-08-15',
                            'approval_status' => 'approved_kepala_unit',
                            'approved_kepala_unit_at' => '2026-08-15 10:00:00',
                        ],
                    ],
                ],
            ],
        ], 200),
        'https://ekskur-test.test/api/ws1/units*' => Http::response([
            'data' => [
                ['id' => '1', 'name' => 'SMA'],
            ],
        ], 200),
    ]);

    $response = $this->postJson('/api/webhooks/ws2/kehadiran-binsus', [], [
        'X-API-Key' => 'test-ws2-api-key',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'source' => 'ws2',
            'entity' => 'kehadiran-binsus',
            'result' => [
                'success' => true,
                'synced' => 1,
            ],
        ]);

    $this->assertDatabaseHas('honor_bimbingan_khusus', [
        'monitoring_id' => 'mon-binsus-001',
        'binsus_id' => 'binsus-uuid-1',
        'nama_pelatih' => 'BU SITI',
    ]);
});

test('WS-2 webhook triggers all sync successfully', function () {
    Http::fake([
        'https://ekskur-test.test/api/master-ekskur' => Http::response(['data' => []], 200),
        'https://ekskur-test.test/api/master-binpres' => Http::response(['data' => []], 200),
        'https://ekskur-test.test/api/master-bpn' => Http::response(['data' => []], 200),
        'https://ekskur-test.test/api/master-pm' => Http::response(['data' => []], 200),
        'https://ekskur-test.test/api/master-binsus' => Http::response(['data' => []], 200),
        'https://ekskur-test.test/api/ws1/units' => Http::response(['data' => []], 200),
        'https://ekskur-test.test/api/laporan-kehadiran-pelatih*' => Http::response(['data' => []], 200),
        'https://ekskur-test.test/api/bina-prestasi/laporan-kehadiran-pelatih*' => Http::response(['data' => []], 200),
        'https://ekskur-test.test/api/bina-prestasi-non-akademik/laporan-kehadiran-pelatih*' => Http::response(['data' => []], 200),
        'https://ekskur-test.test/api/laporan-kehadiran-guru-pm*' => Http::response(['data' => []], 200),
        'https://ekskur-test.test/api/laporan-kehadiran-guru-binsus*' => Http::response(['data' => []], 200),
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
