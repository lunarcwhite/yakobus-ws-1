<?php

namespace Tests\Unit\Honor;

use App\Enums\StatusApprovalProposal;
use App\Models\Ekstrakurikuler;
use App\Models\Employee;
use App\Models\HonorEkskur;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\ProgramKerja;
use App\Models\RekapHonorPerOrang;
use App\Models\TahunPelajaran;
use App\Services\Ekskur\EkskurHonorImporter;
use App\Utils\Honor\CoachNameParser;
use App\Utils\Honor\RekapHonorMatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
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

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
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
        $table->string('employee_id')->nullable();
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

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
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

    TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);
});

test('CoachNameParser cleans coach names accurately across various formats', function () {
    expect(CoachNameParser::clean('Bela Ardianti Simbolon - Tim Inovia Kosasih'))
        ->toBe('Bela Ardianti Simbolon');

    expect(CoachNameParser::clean('Maria Ika Anggraini - Tim Inovia Kosasih'))
        ->toBe('Maria Ika Anggraini');

    expect(CoachNameParser::clean('Coach Anton – Sanggar Merpati')) // en-dash
        ->toBe('Coach Anton');

    expect(CoachNameParser::clean('Coach Budi — Klub Olahraga')) // em-dash
        ->toBe('Coach Budi');

    expect(CoachNameParser::clean('Budi Santoso (Pelatih Basket)'))
        ->toBe('Budi Santoso');

    expect(CoachNameParser::clean('Inovia Kosasih'))
        ->toBe('Inovia Kosasih');

    expect(CoachNameParser::clean(''))
        ->toBe('');

    expect(CoachNameParser::clean(null))
        ->toBe('');
});

test('CoachNameParser extracts affiliation from raw coach name', function () {
    expect(CoachNameParser::extractAffiliation('Bela Ardianti Simbolon - Tim Inovia Kosasih'))
        ->toBe('Tim Inovia Kosasih');

    expect(CoachNameParser::extractAffiliation('Maria Ika Anggraini – Tim Inovia Kosasih'))
        ->toBe('Tim Inovia Kosasih');

    expect(CoachNameParser::extractAffiliation('Budi Santoso (Pelatih Basket)'))
        ->toBe('Pelatih Basket');

    expect(CoachNameParser::extractAffiliation('Inovia Kosasih'))
        ->toBeNull();
});

test('CoachNameParser findEmployee never falsely matches team name to another coach', function () {
    $empInovia = Employee::create([
        'nama' => 'Inovia Kosasih',
        'unit' => 'SMP',
        'employment_status' => 'PKS',
    ]);
    $empBela = Employee::create([
        'nama' => 'Bela Ardianti Simbolon',
        'unit' => 'SMP',
        'employment_status' => 'PKS',
    ]);

    $allEmployees = Employee::all();

    // 1. Bela Ardianti Simbolon - Tim Inovia Kosasih MUST match Bela Ardianti Simbolon
    $matchedBela = CoachNameParser::findEmployee($allEmployees, 'Bela Ardianti Simbolon - Tim Inovia Kosasih');
    expect($matchedBela)->not->toBeNull()
        ->and($matchedBela->id)->toBe($empBela->id)
        ->and($matchedBela->nama)->toBe('Bela Ardianti Simbolon');

    // 2. Maria Ika Anggraini - Tim Inovia Kosasih MUST NOT match Inovia Kosasih!
    // Since Maria is not registered in Employee, it should return null safely.
    $matchedMaria = CoachNameParser::findEmployee($allEmployees, 'Maria Ika Anggraini - Tim Inovia Kosasih');
    expect($matchedMaria)->toBeNull();

    // 3. If Maria is later registered in Employee, it matches Maria
    $empMaria = Employee::create([
        'nama' => 'Maria Ika Anggraini',
        'unit' => 'SMP',
        'employment_status' => 'PKS',
    ]);
    $allEmployeesRefreshed = Employee::all();

    $matchedMariaRegistered = CoachNameParser::findEmployee($allEmployeesRefreshed, 'Maria Ika Anggraini - Tim Inovia Kosasih');
    expect($matchedMariaRegistered)->not->toBeNull()
        ->and($matchedMariaRegistered->id)->toBe($empMaria->id)
        ->and($matchedMariaRegistered->nama)->toBe('Maria Ika Anggraini');
});

test('EkskurHonorImporter imports Bela and Maria separately without attributing Maria to Inovia Kosasih', function () {
    $org = Organization::create(['nama_organization' => 'SMP']);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Seni',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => 1,
    ]);

    Ekstrakurikuler::create([
        'ekskur_api_id' => 'ekskul-tari',
        'nama_ekskul' => 'Tari',
        'fee_pertemuan' => 175000,
        'id_program_kerja' => $proker->id,
        'is_active' => true,
    ]);

    // Master Employee: Inovia Kosasih and Bela Ardianti Simbolon exist
    // Maria Ika Anggraini is an external coach not in master Employee
    $empInovia = Employee::create(['nama' => 'Inovia Kosasih', 'unit' => 'SMP', 'employment_status' => 'PKS']);
    $empBela = Employee::create(['nama' => 'Bela Ardianti Simbolon', 'unit' => 'SMP', 'employment_status' => 'PKS']);

    Http::fake([
        '*/laporan-kehadiran-pelatih*' => Http::response([
            'data' => [
                [
                    'ekskul_id' => 'ekskul-tari',
                    'ekstrakurikuler' => 'Tari',
                    'guru_aktor_pendukung' => 'Bela Ardianti Simbolon - Tim Inovia Kosasih',
                    'unit' => 'SMP',
                    'pelatih' => ['id' => 'PEL-BELA', 'transport' => true],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-bela-1',
                            'tanggal' => '2026-08-20',
                            'approval_status' => 'approved',
                            'approved_kepala_unit_at' => '2026-08-20 12:00:00',
                        ],
                    ],
                ],
                [
                    'ekskul_id' => 'ekskul-tari',
                    'ekstrakurikuler' => 'Tari',
                    'guru_aktor_pendukung' => 'Maria Ika Anggraini - Tim Inovia Kosasih',
                    'unit' => 'SMP',
                    'pelatih' => ['id' => 'PEL-MARIA', 'transport' => true],
                    'detail_pertemuan' => [
                        [
                            'monitoring_id' => 'mon-maria-1',
                            'tanggal' => '2026-08-22',
                            'approval_status' => 'approved',
                            'approved_kepala_unit_at' => '2026-08-22 12:00:00',
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $synced = EkskurHonorImporter::import(['bulan' => 8, 'tahun' => 2026]);
    expect($synced)->toBe(2);

    $honorBela = HonorEkskur::where('monitoring_id', 'mon-bela-1')->first();
    $honorMaria = HonorEkskur::where('monitoring_id', 'mon-maria-1')->first();

    // Bela matches Bela Ardianti Simbolon
    expect($honorBela->id_employee)->toBe($empBela->id)
        ->and($honorBela->pengajuanHonor->nama_employee)->toBe('BELA ARDIANTI SIMBOLON');

    // Maria DOES NOT match Inovia Kosasih! Her name is cleanly cleaned as MARIA IKA ANGGRAINI
    expect($honorMaria->id_employee)->toBeNull()
        ->and($honorMaria->pengajuanHonor->nama_employee)->toBe('MARIA IKA ANGGRAINI');

    // Generate RekapHonorPerOrang as done during Finance approval
    RekapHonorMatcher::findOrCreateForPengajuan($honorBela->pengajuanHonor);
    RekapHonorMatcher::findOrCreateForPengajuan($honorMaria->pengajuanHonor);

    // Check RekapHonorPerOrang created
    $rekaps = RekapHonorPerOrang::where('bulan', 8)->get();
    
    // There must be 2 records: BELA ARDIANTI SIMBOLON and MARIA IKA ANGGRAINI
    // INOVIA KOSASIH must NOT have a rekap record!
    expect($rekaps)->toHaveCount(2)
        ->and($rekaps->pluck('nama')->all())->toContain('BELA ARDIANTI SIMBOLON')
        ->and($rekaps->pluck('nama')->all())->toContain('MARIA IKA ANGGRAINI')
        ->and($rekaps->pluck('nama')->all())->not->toContain('INOVIA KOSASIH');
});

test('honor:fix-mismatched-coaches command repairs hijacked coach records and restores Maria Ika Anggraini', function () {
    $org = Organization::create(['nama_organization' => 'SMP']);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Tari',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => 1,
    ]);

    $empInovia = Employee::create(['nama' => 'Inovia Kosasih', 'unit' => 'SMP', 'employment_status' => 'PKS']);
    $empBela = Employee::create(['nama' => 'Bela Ardianti Simbolon', 'unit' => 'SMP', 'employment_status' => 'PKS']);

    // Simulate corrupted state:
    // 1. Rekap for Inovia Kosasih was mistakenly created with Maria's honor attached
    $rekapInovia = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'INOVIA KOSASIH',
        'id_employee' => $empInovia->id,
        'total_honor' => 235000,
    ]);

    $corruptedHonor = HonorEkskur::create([
        'bulan' => 8,
        'ekstrakurikuler' => 'Tari',
        'guru_pendukung_api' => 'Maria Ika Anggraini - Tim Inovia Kosasih',
        'tanggal_pertemuan' => '2026-08-12',
        'id_employee' => $empInovia->id, // corrupted: pointed to Inovia
        'id_program_kerja' => $proker->id,
        'id_organization' => $org->id,
        'fee' => 175000,
    ]);

    // Corrupted pengajuan honor linked to Inovia Kosasih and her rekap
    $corruptedPengajuan = $corruptedHonor->pengajuanHonor;
    $corruptedPengajuan->update([
        'id_employee' => $empInovia->id,
        'nama_employee' => 'INOVIA KOSASIH',
        'rekap_honor_per_orang_id' => $rekapInovia->id,
        'fee' => 175000,
        'transport' => true,
        'total_amount' => 235000,
    ]);

    // Run the fix command
    Artisan::call('honor:fix-mismatched-coaches');

    // Fresh inspection
    $corruptedHonor->refresh();
    $corruptedPengajuan->refresh();

    // 1. id_employee on honor must be cleared from Inovia
    expect($corruptedHonor->id_employee)->toBeNull();

    // 2. nama_employee on PengajuanHonor must be restored to MARIA IKA ANGGRAINI
    expect($corruptedPengajuan->nama_employee)->toBe('MARIA IKA ANGGRAINI')
        ->and($corruptedPengajuan->id_employee)->toBeNull();

    // 3. New rekap for Maria Ika Anggraini must be created
    $rekapMaria = RekapHonorPerOrang::where('nama', 'MARIA IKA ANGGRAINI')->where('bulan', 8)->first();
    expect($rekapMaria)->not->toBeNull()
        ->and($corruptedPengajuan->rekap_honor_per_orang_id)->toBe($rekapMaria->id)
        ->and((float)$rekapMaria->total_honor)->toBe(235000.0);

    // 4. Empty Inovia Kosasih rekap must be cleaned up
    expect(RekapHonorPerOrang::find($rekapInovia->id))->toBeNull();
});

test('CoachNameParser findEmployee never matches ICHA to RICHARD ABSALOM HUTABARAT', function () {
    $empRichard = Employee::create([
        'nama' => 'RICHARD ABSALOM HUTABARAT',
        'unit' => 'SMA',
        'employment_status' => 'PKS',
    ]);
    $empSiti = Employee::create([
        'nama' => 'SITI KHAIRUNNISA',
        'unit' => 'EKSTERNAL',
        'employment_status' => 'PKS',
    ]);

    $allEmployees = Employee::all();

    // 'ICHA' must NOT match 'RICHARD ABSALOM HUTABARAT' (substring dalam satu kata tidak boleh mencocokkan)
    $matchedIcha = CoachNameParser::findEmployee($allEmployees, 'ICHA');
    expect($matchedIcha)->toBeNull();

    // 'Siti Khairunnisa' must match Siti Khairunnisa
    $matchedSiti = CoachNameParser::findEmployee($allEmployees, 'Siti Khairunnisa');
    expect($matchedSiti)->not->toBeNull()
        ->and($matchedSiti->id)->toBe($empSiti->id)
        ->and($matchedSiti->nama)->toBe('SITI KHAIRUNNISA');
});

test('CoachNameParser findEmployee matches title-normalized and multi-word names accurately', function () {
    $empSuhendri = Employee::create([
        'nama' => 'SUHENDRI, SH.',
        'unit' => 'SMP',
        'employment_status' => 'PKS',
    ]);
    $empDesi = Employee::create([
        'nama' => 'SITI DESIMAYANTI HERLINA, SE.',
        'unit' => 'SD',
        'employment_status' => 'PKS',
    ]);
    $empErlina = Employee::create([
        'nama' => 'ERLINA',
        'unit' => 'TK',
        'employment_status' => 'PKS',
    ]);
    $empPingkan = Employee::create([
        'nama' => 'DRA. PINGKAN MARGARETH TF',
        'unit' => 'SMA',
        'employment_status' => 'PKS',
    ]);

    $allEmployees = Employee::all();

    // SUHENDRI matches SUHENDRI, SH.
    $matchedSuhendri = CoachNameParser::findEmployee($allEmployees, 'SUHENDRI');
    expect($matchedSuhendri)->not->toBeNull()
        ->and($matchedSuhendri->id)->toBe($empSuhendri->id);

    // SITI DESIMAYANTI HERLINA matches SITI DESIMAYANTI HERLINA, SE., NOT ERLINA!
    $matchedDesi = CoachNameParser::findEmployee($allEmployees, 'SITI DESIMAYANTI HERLINA');
    expect($matchedDesi)->not->toBeNull()
        ->and($matchedDesi->id)->toBe($empDesi->id)
        ->and($matchedDesi->id)->not->toBe($empErlina->id);

    // PINGKAN MARGARETH matches DRA. PINGKAN MARGARETH TF
    $matchedPingkan = CoachNameParser::findEmployee($allEmployees, 'PINGKAN MARGARETH');
    expect($matchedPingkan)->not->toBeNull()
        ->and($matchedPingkan->id)->toBe($empPingkan->id);
});

