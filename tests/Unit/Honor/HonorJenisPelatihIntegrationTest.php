<?php

namespace Tests\Unit\Honor;

use App\Enums\StatusApprovalProposal;
use App\Models\Employee;
use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorEkskur;
use App\Models\HonorNonEkskur;
use App\Models\HonorPendalamanMateri;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\ProgramKerja;
use App\Models\RekapHonorPerOrang;
use App\Models\TahunPelajaran;
use App\Services\Ekskur\EkskurHonorImporter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('pengajuan_honors');
    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::dropIfExists('honor');
    Schema::dropIfExists('honor_bina_prestasi_akademik');
    Schema::dropIfExists('honor_bina_prestasi_non_akademik');
    Schema::dropIfExists('honor_pendalaman_materi');
    Schema::dropIfExists('rincian_honor');
    Schema::dropIfExists('ekstrakurikulers');
    Schema::dropIfExists('ekstrakurikuler');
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
        $table->string('employee_id')->nullable();
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->string('nama_program_kerja')->nullable();
        $table->string('kode_program_kerja')->nullable();
        $table->string('status_approval')->nullable();
        $table->string('status_input_project')->nullable();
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
        $table->string('jenis_pelatih')->nullable();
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

    Schema::create('honor_bina_prestasi_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('bp_id')->nullable();
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->unsignedInteger('bulan')->nullable();
        $table->double('fee', 15, 2)->default(0);
        $table->string('monitoring_id')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('honorable_id')->nullable();
        $table->string('honorable_type')->nullable();
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->string('jenis_pelatih')->nullable();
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

    \DB::table('fee_transports')->insert([
        'jumlah' => 60000,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
});

test('PengajuanHonor respects jenis_pelatih over employee employment status', function () {
    // 1. Kasus jenis_pelatih = 'Internal', meskipun id_employee null -> harus Internal
    $ph1 = PengajuanHonor::create([
        'jenis_pelatih' => 'Internal',
        'id_employee' => null,
        'nama_employee' => 'YOHANNA MARGARETHA',
        'fee' => 150000,
        'total_amount' => 150000,
    ]);
    expect($ph1->isInternal())->toBeTrue()
        ->and($ph1->isEksternal())->toBeFalse();

    // 2. Kasus jenis_pelatih = 'Eksternal', meskipun terhubung ke employee tetap -> harus Eksternal
    $empTetap = Employee::create([
        'nama' => 'Budi Tetap',
        'employment_status' => 'TETAP',
    ]);
    $ph2 = PengajuanHonor::create([
        'jenis_pelatih' => 'Eksternal',
        'id_employee' => $empTetap->id,
        'nama_employee' => 'BUDI TETAP',
        'fee' => 150000,
        'total_amount' => 210000,
    ]);
    expect($ph2->isEksternal())->toBeTrue()
        ->and($ph2->isInternal())->toBeFalse();

    // 3. Kasus fallback jenis_pelatih = null:
    // a. id_employee null -> Eksternal
    $ph3 = PengajuanHonor::create([
        'jenis_pelatih' => null,
        'id_employee' => null,
        'nama_employee' => 'COACH LUAR',
        'fee' => 150000,
        'total_amount' => 210000,
    ]);
    expect($ph3->isEksternal())->toBeTrue()
        ->and($ph3->isInternal())->toBeFalse();

    // b. employee dengan status PKS -> Eksternal
    $empPks = Employee::create([
        'nama' => 'Joko PKS',
        'employment_status' => 'PKS',
    ]);
    $ph4 = PengajuanHonor::create([
        'jenis_pelatih' => null,
        'id_employee' => $empPks->id,
        'nama_employee' => 'JOKO PKS',
        'fee' => 150000,
        'total_amount' => 210000,
    ]);
    expect($ph4->isEksternal())->toBeTrue()
        ->and($ph4->isInternal())->toBeFalse();

    // c. employee dengan status TETAP -> Internal
    $ph5 = PengajuanHonor::create([
        'jenis_pelatih' => null,
        'id_employee' => $empTetap->id,
        'nama_employee' => 'BUDI TETAP',
        'fee' => 150000,
        'total_amount' => 150000,
    ]);
    expect($ph5->isInternal())->toBeTrue()
        ->and($ph5->isEksternal())->toBeFalse();
});

test('HonorEkskur saved hook propagates jenis_pelatih to PengajuanHonor', function () {
    $honor = HonorEkskur::create([
        'pelatih_id' => 'p-001',
        'guru_pendukung_api' => 'Yohanna Margaretha',
        'jenis_pelatih' => 'Internal',
        'tanggal_pertemuan' => '2026-08-11',
        'bulan' => 8,
        'fee' => 100000,
        'monitoring_id' => 'm-001',
    ]);

    $ph = $honor->pengajuanHonor;
    expect($ph)->not->toBeNull()
        ->and($ph->jenis_pelatih)->toBe('Internal')
        ->and($ph->isInternal())->toBeTrue();
});

test('HonorBinaPrestasiAkademik saved hook propagates jenis_pelatih to PengajuanHonor', function () {
    $honor = HonorBinaPrestasiAkademik::create([
        'bp_id' => 'bp-01',
        'pelatih_id' => 'p-002',
        'nama_pelatih' => 'Coach Anton',
        'jenis_pelatih' => 'Eksternal',
        'tanggal_pertemuan' => '2026-08-15',
        'bulan' => 8,
        'fee' => 120000,
        'monitoring_id' => 'm-002',
    ]);

    $ph = $honor->pengajuanHonor;
    expect($ph)->not->toBeNull()
        ->and($ph->jenis_pelatih)->toBe('Eksternal')
        ->and($ph->isEksternal())->toBeTrue();
});

test('RekapHonorPerOrang in_out attribute evaluates based on PengajuanHonor isEksternal', function () {
    $rekap = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'YOHANNA MARGARETHA',
    ]);

    // Pengajuan Internal
    $ph1 = PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $rekap->id,
        'jenis_pelatih' => 'Internal',
        'nama_employee' => 'YOHANNA MARGARETHA',
        'fee' => 100000,
        'total_amount' => 100000,
        'bulan' => '8',
    ]);

    $rekap->refresh();
    expect($rekap->in_out)->toBe('IN');

    // Tambah Pengajuan Eksternal ke rekap yang sama
    $ph2 = PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $rekap->id,
        'jenis_pelatih' => 'Eksternal',
        'nama_employee' => 'YOHANNA MARGARETHA',
        'fee' => 150000,
        'transport' => true,
        'total_amount' => 210000,
        'bulan' => '8',
    ]);

    $rekap->refresh();
    expect($rekap->in_out)->toBe('IN, OUT');
});

test('EkskurHonorImporter imports pelatih.jenis and pelatih.transport correctly', function () {
    $org = Organization::create([
        'nama_organization' => 'SMP',
    ]);

    $tp = TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2027-06-30',
        'is_active' => true,
    ]);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekstrakurikuler SMP',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    $ekskul = \App\Models\Ekstrakurikuler::create([
        'ekskur_api_id' => 'ekskul-uuid-1',
        'nama_ekskul' => 'Agape (Seni Sastra)',
        'fee_pertemuan' => 100000,
        'id_program_kerja' => $proker->id,
        'is_active' => true,
    ]);

    Http::fake([
        '*/ws1/units' => Http::response([
            'data' => [
                ['id' => 1, 'name' => 'SMP'],
            ],
        ], 200),
    ]);

    $rows = [
        [
            'unit' => 'SMP',
            'bulan' => 'Agustus',
            'nama_program' => 'Kegiatan Ekstrakurikuler',
            'guru_aktor_pendukung' => 'Yohanna Margaretha',
            'pelatih_id' => 'pelatih-uuid-yohanna',
            'pelatih' => [
                'id' => 'pelatih-uuid-yohanna',
                'nama_pelatih' => 'Yohanna Margaretha',
                'kontak' => null,
                'jenis' => 'Internal',
                'transport' => false,
            ],
            'ekstrakurikuler' => 'Agape (Seni Sastra)',
            'ekskul_id' => 'ekskul-uuid-1',
            'ekskul_kelas_id' => 'kelas-uuid-1',
            'nama_kelas' => 'Agape 1',
            'tanggal_jam_p1' => '11 Agu 2026 14:00:00-16:00:00',
            'siswa_hadir_p1' => 11,
            'detail_pertemuan' => [
                [
                    'monitoring_id' => 'mon-uuid-1',
                    'tanggal' => '2026-08-11',
                    'approved_kepala_unit_at' => '2026-08-12 10:00:00',
                    'approval_status' => 'pending',
                ],
            ],
        ],
        [
            'unit' => 'SMP',
            'bulan' => 'Agustus',
            'nama_program' => 'Kegiatan Ekstrakurikuler',
            'guru_aktor_pendukung' => 'Coach Doni Eksternal',
            'pelatih_id' => 'pelatih-uuid-doni',
            'pelatih' => [
                'id' => 'pelatih-uuid-doni',
                'nama_pelatih' => 'Coach Doni Eksternal',
                'kontak' => null,
                'jenis' => 'Eksternal',
                'transport' => true,
            ],
            'ekstrakurikuler' => 'Agape (Seni Sastra)',
            'ekskul_id' => 'ekskul-uuid-1',
            'ekskul_kelas_id' => 'kelas-uuid-1',
            'nama_kelas' => 'Agape 1',
            'tanggal_jam_p1' => '11 Agu 2026 14:00:00-16:00:00',
            'siswa_hadir_p1' => 11,
            'detail_pertemuan' => [
                [
                    'monitoring_id' => 'mon-uuid-2',
                    'tanggal' => '2026-08-11',
                    'approved_kepala_unit_at' => '2026-08-12 10:00:00',
                    'approval_status' => 'pending',
                ],
            ],
        ],
    ];

    $count = EkskurHonorImporter::import(['rows' => $rows]);
    expect($count)->toBe(2);

    $honorYohanna = HonorEkskur::where('pelatih_id', 'pelatih-uuid-yohanna')->first();
    expect($honorYohanna)->not->toBeNull()
        ->and($honorYohanna->jenis_pelatih)->toBe('Internal');

    $phYohanna = $honorYohanna->pengajuanHonor;
    expect($phYohanna->jenis_pelatih)->toBe('Internal')
        ->and($phYohanna->transport)->toBeFalse()
        ->and($phYohanna->isInternal())->toBeTrue()
        ->and($phYohanna->total_amount)->toEqual(100000);

    $honorDoni = HonorEkskur::where('pelatih_id', 'pelatih-uuid-doni')->first();
    expect($honorDoni)->not->toBeNull()
        ->and($honorDoni->jenis_pelatih)->toBe('Eksternal');

    $phDoni = $honorDoni->pengajuanHonor;
    expect($phDoni->jenis_pelatih)->toBe('Eksternal')
        ->and($phDoni->transport)->toBeTrue()
        ->and($phDoni->isEksternal())->toBeTrue()
        ->and($phDoni->total_amount)->toEqual(160000); // 100.000 fee + 60.000 transport
});
