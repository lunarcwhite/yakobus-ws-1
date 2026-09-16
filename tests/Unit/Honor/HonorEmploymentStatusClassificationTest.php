<?php

namespace Tests\Unit\Honor;

use App\Enums\StatusApprovalProposal;
use App\Http\Controllers\Cetak\CetakHonorController;
use App\Models\Employee;
use App\Models\HonorEkskur;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\ProgramKerja;
use App\Models\RekapHonorPerOrang;
use App\Models\TahunPelajaran;
use App\Models\User;
use App\Services\Ekskur\EkskurHonorImporter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('pengajuan_honors');
    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::dropIfExists('honor');
    Schema::dropIfExists('ekstrakurikuler');
    Schema::dropIfExists('ekstrakurikulers');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('tahun_pelajaran');
    Schema::dropIfExists('fee_transports');

    Schema::create('fee_transports', function (Blueprint $table) {
        $table->id();
        $table->double('jumlah', 15, 2)->default(60000);
        $table->timestamps();
    });

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('tahun_pelajaran_id')->nullable();
        $table->string('nama_bidang')->nullable();
        $table->timestamps();
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->boolean('tampilkan_di_filter')->default(true);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama')->nullable();
        $table->string('unit')->nullable();
        $table->string('employment_status')->nullable();
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->string('nama_program_kerja')->nullable();
        $table->string('kode_program_kerja')->nullable();
        $table->string('status_approval')->nullable();
        $table->string('status_input_project')->nullable();
        $table->unsignedBigInteger('id_bidang')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('ekstrakurikulers', function (Blueprint $table) {
        $table->id();
        $table->string('ekskur_api_id')->nullable();
        $table->string('nama_ekskul')->nullable();
        $table->double('fee_pertemuan', 15, 2)->default(0);
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('honor', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('guru_pendukung_api')->nullable();
        $table->string('ekstrakurikuler')->nullable();
        $table->string('nama_program_api')->nullable();
        $table->string('unit')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->unsignedInteger('bulan')->nullable();
        $table->double('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('monitoring_id')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->string('catatan_reject_api')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('honorable_id')->nullable();
        $table->string('honorable_type')->nullable();
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->double('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(0);
        $table->double('total_amount', 15, 2)->default(0);
        $table->unsignedTinyInteger('status_approval')->default(0);
        $table->dateTime('submitted_at')->nullable();
        $table->dateTime('approved_at')->nullable();
        $table->dateTime('rejected_at')->nullable();
        $table->dateTime('approved_ku_at')->nullable();
        $table->integer('tahun')->nullable();
        $table->text('catatan')->nullable();
        $table->string('source')->nullable();
        $table->string('tanggal')->nullable();
        $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
        $table->timestamps();
    });

    Schema::create('rekap_honor_per_orangs', function (Blueprint $table) {
        $table->id();
        $table->unsignedInteger('bulan');
        $table->string('nama')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->double('total_honor', 15, 2)->default(0);
        $table->double('dibayarkan', 15, 2)->default(0);
        $table->date('tanggal_dibayarkan')->nullable();
        $table->text('catatan')->nullable();
        $table->timestamps();
    });

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type'], 'model_has_roles_model_id_model_type_index');
        });
    }

    TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);
});

test('Employee isEksternal and isInternal correctly evaluates PKS, PKH, and other employment statuses case-insensitively', function () {
    $empPksUpper = Employee::create(['nama' => 'PKS Upper', 'employment_status' => 'PKS', 'unit' => 'SMA']);
    $empPksLower = Employee::create(['nama' => 'PKS Lower', 'employment_status' => 'pks', 'unit' => 'SMA']);
    $empPkhUpper = Employee::create(['nama' => 'PKH Upper', 'employment_status' => 'PKH', 'unit' => 'SMA']);
    $empPkhLower = Employee::create(['nama' => 'PKH Lower', 'employment_status' => 'pkh', 'unit' => 'SMA']);

    $empPkwtt = Employee::create(['nama' => 'PKWTT User', 'employment_status' => 'PKWTT', 'unit' => 'SMA']);
    $empPkwt = Employee::create(['nama' => 'PKWT User', 'employment_status' => 'PKWT', 'unit' => 'SMA']);
    $empNull = Employee::create(['nama' => 'Null Status User', 'employment_status' => null, 'unit' => 'SMA']);
    $empLegacyUnit = Employee::create(['nama' => 'Legacy Unit But PKWTT', 'employment_status' => 'PKWTT', 'unit' => 'EKSTERNAL']);

    expect($empPksUpper->isEksternal())->toBeTrue()
        ->and($empPksUpper->isInternal())->toBeFalse()
        ->and($empPksLower->isEksternal())->toBeTrue()
        ->and($empPksLower->isInternal())->toBeFalse()
        ->and($empPkhUpper->isEksternal())->toBeTrue()
        ->and($empPkhUpper->isInternal())->toBeFalse()
        ->and($empPkhLower->isEksternal())->toBeTrue()
        ->and($empPkhLower->isInternal())->toBeFalse()
        ->and($empPkwtt->isEksternal())->toBeFalse()
        ->and($empPkwtt->isInternal())->toBeTrue()
        ->and($empPkwt->isEksternal())->toBeFalse()
        ->and($empPkwt->isInternal())->toBeTrue()
        ->and($empNull->isEksternal())->toBeFalse()
        ->and($empNull->isInternal())->toBeTrue()
        ->and($empLegacyUnit->isEksternal())->toBeFalse() // Unit EKSTERNAL is ignored; employment_status PKWTT governs!
        ->and($empLegacyUnit->isInternal())->toBeTrue();
});

test('EkskurHonorImporter assigns fallback transport to PKS and PKH coaches but not to internal PKWTT teachers', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Proker',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => 1,
    ]);

    $coachPks = Employee::create(['nama' => 'Pelatih Basket PKS', 'unit' => 'SMA', 'employment_status' => 'PKS']);
    $coachPkh = Employee::create(['nama' => 'Pelatih Futsal PKH', 'unit' => 'SMA', 'employment_status' => 'PKH']);
    $teacherInternal = Employee::create(['nama' => 'Guru Internal SMA', 'unit' => 'SMA', 'employment_status' => 'PKWTT']);

    Http::fake([
        '*/laporan-kehadiran-pelatih*' => Http::response([
            'data' => [
                [
                    'ekskul_id' => 'ekskul-1',
                    'ekstrakurikuler' => 'Basket',
                    'guru_aktor_pendukung' => 'Pelatih Basket PKS',
                    'unit' => 'SMA',
                    'pelatih' => ['id' => 'PEL-PKS'], // transport key omitted to trigger fallback
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-pks-1',
                            'tanggal' => '2026-08-15',
                            'approval_status' => 'approved',
                            'approved_kepala_unit_at' => '2026-08-15 10:00:00',
                        ],
                    ],
                ],
                [
                    'ekskul_id' => 'ekskul-2',
                    'ekstrakurikuler' => 'Futsal',
                    'guru_aktor_pendukung' => 'Pelatih Futsal PKH',
                    'unit' => 'SMA',
                    'pelatih' => ['id' => 'PEL-PKH'], // transport key omitted to trigger fallback
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-pkh-1',
                            'tanggal' => '2026-08-15',
                            'approval_status' => 'approved',
                            'approved_kepala_unit_at' => '2026-08-15 10:00:00',
                        ],
                    ],
                ],
                [
                    'ekskul_id' => 'ekskul-3',
                    'ekstrakurikuler' => 'Pramuka',
                    'guru_aktor_pendukung' => 'Guru Internal SMA',
                    'unit' => 'SMA',
                    'pelatih' => ['id' => 'PEL-INT'], // transport key omitted to trigger fallback
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-int-1',
                            'tanggal' => '2026-08-15',
                            'approval_status' => 'approved',
                            'approved_kepala_unit_at' => '2026-08-15 10:00:00',
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    \App\Models\Ekstrakurikuler::create([
        'ekskur_api_id' => 'ekskul-1',
        'nama_ekskul' => 'Basket',
        'fee_pertemuan' => 150000,
        'id_program_kerja' => $proker->id,
        'is_active' => true,
    ]);
    \App\Models\Ekstrakurikuler::create([
        'ekskur_api_id' => 'ekskul-2',
        'nama_ekskul' => 'Futsal',
        'fee_pertemuan' => 150000,
        'id_program_kerja' => $proker->id,
        'is_active' => true,
    ]);
    \App\Models\Ekstrakurikuler::create([
        'ekskur_api_id' => 'ekskul-3',
        'nama_ekskul' => 'Pramuka',
        'fee_pertemuan' => 120000,
        'id_program_kerja' => $proker->id,
        'is_active' => true,
    ]);

    $synced = EkskurHonorImporter::import(['bulan' => 8, 'tahun' => 2026]);
    expect($synced)->toBe(3);

    $honorPks = HonorEkskur::where('monitoring_id', 'mon-pks-1')->first();
    $honorPkh = HonorEkskur::where('monitoring_id', 'mon-pkh-1')->first();
    $honorInt = HonorEkskur::where('monitoring_id', 'mon-int-1')->first();

    // PKS and PKH get transport automatically via fallback
    expect($honorPks->pengajuanHonor->transport)->toBeTrue()
        ->and((float)$honorPks->pengajuanHonor->total_amount)->toBe(210000.0) // 150000 + 60000
        ->and($honorPkh->pengajuanHonor->transport)->toBeTrue()
        ->and((float)$honorPkh->pengajuanHonor->total_amount)->toBe(210000.0) // 150000 + 60000
        // Internal PKWTT teacher does NOT get transport
        ->and($honorInt->pengajuanHonor->transport)->toBeFalse()
        ->and((float)$honorInt->pengajuanHonor->total_amount)->toBe(120000.0);
});

test('RekapHonorPerOrang in_out classifies PKS and PKH as OUT and PKWTT as IN', function () {
    $empPks = Employee::create(['nama' => 'COACH PKS', 'unit' => 'SMP', 'employment_status' => 'PKS']);
    $empPkh = Employee::create(['nama' => 'COACH PKH', 'unit' => 'SMP', 'employment_status' => 'PKH']);
    $empPkwtt = Employee::create(['nama' => 'GURU PKWTT', 'unit' => 'SMP', 'employment_status' => 'PKWTT']);

    $rPks = RekapHonorPerOrang::create(['bulan' => 8, 'nama' => 'COACH PKS', 'id_employee' => $empPks->id]);
    PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $rPks->id,
        'bulan' => 8,
        'id_employee' => $empPks->id,
        'nama_employee' => 'COACH PKS',
        'transport' => false,
        'fee' => 100000,
        'total_amount' => 100000,
    ]);

    $rPkh = RekapHonorPerOrang::create(['bulan' => 8, 'nama' => 'COACH PKH', 'id_employee' => $empPkh->id]);
    PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $rPkh->id,
        'bulan' => 8,
        'id_employee' => $empPkh->id,
        'nama_employee' => 'COACH PKH',
        'transport' => false,
        'fee' => 100000,
        'total_amount' => 100000,
    ]);

    $rPkwtt = RekapHonorPerOrang::create(['bulan' => 8, 'nama' => 'GURU PKWTT', 'id_employee' => $empPkwtt->id]);
    PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $rPkwtt->id,
        'bulan' => 8,
        'id_employee' => $empPkwtt->id,
        'nama_employee' => 'GURU PKWTT',
        'transport' => false,
        'fee' => 100000,
        'total_amount' => 100000,
    ]);

    expect($rPks->fresh()->in_out)->toBe('OUT')
        ->and($rPkh->fresh()->in_out)->toBe('OUT')
        ->and($rPkwtt->fresh()->in_out)->toBe('IN');
});

test('RekapHonorPerUnit SQL subquery aggregates PKS and PKH into out_amount and PKWTT into in_amount', function () {
    $empPks = Employee::create(['nama' => 'EMP PKS', 'unit' => 'SMA', 'employment_status' => 'PKS']);
    $empPkh = Employee::create(['nama' => 'EMP PKH', 'unit' => 'SMA', 'employment_status' => 'PKH']);
    $empInternal = Employee::create(['nama' => 'EMP INTERNAL', 'unit' => 'SMA', 'employment_status' => 'PKWTT']);

    PengajuanHonor::create([
        'bulan' => '8',
        'tahun' => 2026,
        'unit' => 'SMA',
        'id_employee' => $empPks->id,
        'fee' => 100000,
        'transport' => 0,
        'total_amount' => 100000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    PengajuanHonor::create([
        'bulan' => '8',
        'tahun' => 2026,
        'unit' => 'SMA',
        'id_employee' => $empPkh->id,
        'fee' => 150000,
        'transport' => 0,
        'total_amount' => 150000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    PengajuanHonor::create([
        'bulan' => '8',
        'tahun' => 2026,
        'unit' => 'SMA',
        'id_employee' => $empInternal->id,
        'fee' => 200000,
        'transport' => 0,
        'total_amount' => 200000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    $subquery = DB::table('pengajuan_honors')
        ->leftJoin('employee', 'pengajuan_honors.id_employee', '=', 'employee.id')
        ->whereIn('pengajuan_honors.status_approval', [
            StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
            StatusApprovalProposal::DIAPPROVE_FINANCE->value
        ])
        ->select([
            'pengajuan_honors.bulan',
            'pengajuan_honors.unit',
            DB::raw("SUM(CASE 
                WHEN pengajuan_honors.id_employee IS NOT NULL 
                     AND UPPER(TRIM(COALESCE(employee.employment_status, ''))) NOT IN ('PKS', 'PKH') 
                THEN pengajuan_honors.total_amount 
                ELSE 0 
            END) as in_amount"),
            DB::raw("SUM(CASE 
                WHEN pengajuan_honors.id_employee IS NULL 
                     OR UPPER(TRIM(COALESCE(employee.employment_status, ''))) IN ('PKS', 'PKH') 
                THEN pengajuan_honors.total_amount 
                ELSE 0 
            END) as out_amount"),
            DB::raw('SUM(pengajuan_honors.total_amount) as total_amount'),
        ])
        ->groupBy('pengajuan_honors.bulan', 'pengajuan_honors.unit');

    $result = $subquery->first();

    expect((float)$result->in_amount)->toBe(200000.0) // only empInternal
        ->and((float)$result->out_amount)->toBe(250000.0) // empPks (100000) + empPkh (150000)
        ->and((float)$result->total_amount)->toBe(450000.0);
});

test('CetakHonorController filters and maps IN and OUT accurately with PKS and PKH', function () {
    $superAdmin = User::create(['name' => 'Admin PKS Test', 'email' => 'admin_pks@test.com', 'password' => bcrypt('password')]);
    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $superAdmin->assignRole('SUPER_ADMIN');
    $this->actingAs($superAdmin);

    $empInternal = Employee::create(['nama' => 'GURU REGULER', 'unit' => 'SMP', 'employment_status' => 'PKWTT']);
    $empPks = Employee::create(['nama' => 'PELATIH KONTRAK PKS', 'unit' => 'SMP', 'employment_status' => 'PKS']);
    $empPkh = Employee::create(['nama' => 'PELATIH HARIAN PKH', 'unit' => 'SMP', 'employment_status' => 'PKH']);

    PengajuanHonor::create([
        'bulan' => 8,
        'tahun' => 2026,
        'id_employee' => $empInternal->id,
        'nama_employee' => 'GURU REGULER',
        'unit' => 'SMP',
        'kegiatan' => 'Kegiatan Internal',
        'fee' => 300000,
        'transport' => false,
        'total_amount' => 300000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    PengajuanHonor::create([
        'bulan' => 8,
        'tahun' => 2026,
        'id_employee' => $empPks->id,
        'nama_employee' => 'PELATIH KONTRAK PKS',
        'unit' => 'SMP',
        'kegiatan' => 'Kegiatan PKS',
        'fee' => 200000,
        'transport' => false,
        'total_amount' => 200000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    PengajuanHonor::create([
        'bulan' => 8,
        'tahun' => 2026,
        'id_employee' => $empPkh->id,
        'nama_employee' => 'PELATIH HARIAN PKH',
        'unit' => 'SMP',
        'kegiatan' => 'Kegiatan PKH',
        'fee' => 150000,
        'transport' => false,
        'total_amount' => 150000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    $controller = new CetakHonorController();

    // 1. Format per-individu without filter: check in_out labels
    $reqAll = Request::create('/honor/cetak-rekap', 'GET', ['format' => 'per-individu', 'bulan' => '8']);
    $recordsAll = $controller->cetakRekap($reqAll)->getData()['records'];

    expect($recordsAll->firstWhere('nama_employee', 'GURU REGULER')->in_out)->toBe('IN')
        ->and($recordsAll->firstWhere('nama_employee', 'PELATIH KONTRAK PKS')->in_out)->toBe('OUT')
        ->and($recordsAll->firstWhere('nama_employee', 'PELATIH HARIAN PKH')->in_out)->toBe('OUT');

    // 2. Filter IN: only GURU REGULER
    $reqIn = Request::create('/honor/cetak-rekap', 'GET', ['format' => 'per-individu', 'bulan' => '8', 'in_out' => 'IN']);
    $recordsIn = $controller->cetakRekap($reqIn)->getData()['records'];
    expect($recordsIn)->toHaveCount(1)
        ->and($recordsIn->first()->nama_employee)->toBe('GURU REGULER');

    // 3. Filter OUT: PELATIH KONTRAK PKS and PELATIH HARIAN PKH
    $reqOut = Request::create('/honor/cetak-rekap', 'GET', ['format' => 'per-individu', 'bulan' => '8', 'in_out' => 'OUT']);
    $recordsOut = $controller->cetakRekap($reqOut)->getData()['records'];
    expect($recordsOut)->toHaveCount(2);
});
