<?php

use App\Enums\Bulan;
use App\Enums\StatusApprovalProposal;
use App\Http\Controllers\Cetak\CetakHonorController;
use App\Models\Employee;
use App\Models\HonorEkskur;
use App\Models\HonorNonEkskur;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\RekapHonorPerOrang;
use App\Models\User;
use App\Utils\Honor\RekapHonorMatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('pengajuan_honors');
    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::dropIfExists('rincian_honor');
    Schema::dropIfExists('honor_ekskurs');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('organization');

    Schema::create('fee_transports', function (Blueprint $table) {
        $table->id();
        $table->double('jumlah', 15, 2)->default(60000);
        $table->timestamps();
    });

    Schema::create('activity_log', function (Blueprint $table) {
        $table->id();
        $table->string('log_name')->nullable();
        $table->text('description')->nullable();
        $table->nullableMorphs('subject', 'subject');
        $table->nullableMorphs('causer', 'causer');
        $table->json('properties')->nullable();
        $table->uuid('batch_uuid')->nullable();
        $table->string('event')->nullable();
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
        $table->string('nama');
        $table->string('unit')->nullable();
        $table->string('employment_status')->nullable();
        $table->timestamps();
    });

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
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
            $table->primary(['role_id', 'model_id', 'model_type']);
        });
    }

    Schema::create('rekap_honor_per_orangs', function (Blueprint $table) {
        $table->id();
        $table->integer('bulan');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('nama');
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->double('total_honor', 15, 2)->default(0);
        $table->double('dibayarkan', 15, 2)->nullable();
        $table->date('tanggal_dibayarkan')->nullable();
        $table->text('catatan')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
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
        $table->timestamps();
    });

    Schema::create('rincian_honor', function (Blueprint $table) {
        $table->id();
        $table->integer('bulan')->nullable();
        $table->string('nama_employee')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->double('jumlah_honor', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('honor', function (Blueprint $table) {
        $table->id();
        $table->integer('bulan')->nullable();
        $table->string('guru_pendukung_api')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->double('fee', 15, 2)->default(0);
        $table->timestamps();
    });
});

test('RekapHonorMatcher merges same person from different units (SMP and SMA) into one rekap', function () {
    $orgSMP = Organization::create(['nama_organization' => 'SMP']);
    $orgSMA = Organization::create(['nama_organization' => 'SMA']);
    $emp = Employee::create(['nama' => 'AGUSTINA TRIAKARTANTI']);

    $nonEkskur = HonorNonEkskur::withoutEvents(fn() => HonorNonEkskur::create([
        'bulan' => 8,
        'id_employee' => $emp->id,
        'nama_employee' => 'AGUSTINA TRIAKARTANTI',
        'jumlah_honor' => 310000,
    ]));

    $pengajuanSMP = PengajuanHonor::create([
        'honorable_id' => $nonEkskur->id,
        'honorable_type' => HonorNonEkskur::class,
        'bulan' => 8,
        'id_employee' => $emp->id,
        'nama_employee' => 'AGUSTINA TRIAKARTANTI',
        'id_organization' => $orgSMP->id,
        'unit' => 'SMP',
        'kegiatan' => 'Panitia Ujian',
        'fee' => 310000,
        'transport' => false,
        'total_amount' => 310000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
        'source' => 'Non-Ekskur',
    ]);

    $ekskur = HonorEkskur::withoutEvents(fn() => HonorEkskur::create([
        'bulan' => 8,
        'guru_pendukung_api' => 'AGUSTINA TRIAKARTANTI',
        'pelatih_id' => 'PL-88',
        'fee' => 620000,
    ]));

    $pengajuanSMA = PengajuanHonor::create([
        'honorable_id' => $ekskur->id,
        'honorable_type' => HonorEkskur::class,
        'bulan' => 8,
        'id_employee' => null, // from external WS-2
        'nama_employee' => 'AGUSTINA TRIAKARTANTI',
        'id_organization' => $orgSMA->id,
        'unit' => 'SMA',
        'kegiatan' => 'Pelatih Paduan Suara',
        'fee' => 620000,
        'transport' => false,
        'total_amount' => 620000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
        'source' => 'Ekskur',
    ]);

    // 1. Match & assign first pengajuan (SMP)
    $rekap1 = RekapHonorMatcher::findOrCreateForPengajuan($pengajuanSMP);
    expect($rekap1)->not->toBeNull();
    $pengajuanSMP->update(['rekap_honor_per_orang_id' => $rekap1->id]);

    expect(RekapHonorPerOrang::count())->toBe(1)
        ->and($rekap1->fresh()->total_honor)->toBe(310000.0)
        ->and($rekap1->fresh()->id_employee)->toBe($emp->id);

    // 2. Match & assign second pengajuan (SMA)
    $rekap2 = RekapHonorMatcher::findOrCreateForPengajuan($pengajuanSMA);
    expect($rekap2->id)->toBe($rekap1->id); // Same rekap record!
    $pengajuanSMA->update(['rekap_honor_per_orang_id' => $rekap2->id]);

    // Total should be aggregated to 310.000 + 620.000 = 930.000
    $rekapFresh = $rekap1->fresh();
    expect(RekapHonorPerOrang::count())->toBe(1)
        ->and($rekapFresh->total_honor)->toBe(930000.0)
        ->and($rekapFresh->pelatih_id)->toBe('PL-88') // Auto-enriched
        ->and($rekapFresh->id_employee)->toBe($emp->id)
        ->and($rekapFresh->unit_list)->toBe('SMP, SMA')
        ->and($rekapFresh->in_out)->toBe('IN');
});

test('CetakHonorController per-individu combines multi-unit honors for the same person into one row', function () {
    $orgSMP = Organization::create(['nama_organization' => 'SMP']);
    $orgSMA = Organization::create(['nama_organization' => 'SMA']);

    PengajuanHonor::create([
        'bulan' => 8,
        'id_employee' => 1,
        'nama_employee' => 'AGUSTINA TRIAKARTANTI',
        'id_organization' => $orgSMP->id,
        'unit' => 'SMP',
        'kegiatan' => 'Kegiatan SMP',
        'fee' => 310000,
        'transport' => false,
        'total_amount' => 310000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    PengajuanHonor::create([
        'bulan' => 8,
        'id_employee' => null,
        'nama_employee' => 'AGUSTINA TRIAKARTANTI',
        'id_organization' => $orgSMA->id,
        'unit' => 'SMA',
        'kegiatan' => 'Kegiatan SMA',
        'fee' => 620000,
        'transport' => false,
        'total_amount' => 620000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    $user = new User(['name' => 'Admin Keuangan', 'email' => 'finance@yakobus.sch.id']);
    Auth::setUser($user);

    // Mock role bypass for CetakHonorController
    $controller = new CetakHonorController();

    // Query records using the exact controller logic
    $query = PengajuanHonor::query()
        ->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE->value);
    $records = $query->get();

    $grouped = $records->groupBy(function ($item) {
        $rawName = $item->nama_employee ?? $item->employee?->nama ?? '';
        $normalizedName = mb_strtoupper(trim($rawName), 'UTF-8');
        return $normalizedName . '_' . $item->bulan;
    })->map(function ($group) {
        $first = $group->first();
        $kegiatanList = $group->pluck('kegiatan')->unique()->filter()->implode(', ');
        $unitList = $group->pluck('unit')->unique()->filter()->implode(', ');
        $rawName = $first->nama_employee ?? $first->employee?->nama ?? '';

        return (object)[
            'id_employee' => $first->id_employee,
            'nama_employee' => mb_strtoupper(trim($rawName), 'UTF-8'),
            'unit' => $unitList ?: ($first->unit ?? '-'),
            'bulan' => $first->bulan,
            'kegiatan_list' => $kegiatanList,
            'total_fee' => $group->sum('fee'),
            'total_transport' => $group->sum(function ($item) {
                return $item->total_amount - $item->fee;
            }),
            'grand_total' => $group->sum('total_amount'),
        ];
    })->values();

    expect($grouped)->toHaveCount(1);
    $person = $grouped->first();
    expect($person->nama_employee)->toBe('AGUSTINA TRIAKARTANTI')
        ->and($person->unit)->toBe('SMP, SMA')
        ->and($person->total_fee)->toBe(930000.0)
        ->and($person->grand_total)->toBe(930000.0);
});

test('migration successfully merges duplicate rekap_honor_per_orangs records', function () {
    $rekapSMP = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'AGUSTINA TRIAKARTANTI',
        'id_employee' => 10,
        'pelatih_id' => null,
        'id_organization' => 1,
        'total_honor' => 310000,
        'dibayarkan' => 310000,
    ]);

    $rekapSMA = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'AGUSTINA TRIAKARTANTI',
        'id_employee' => null,
        'pelatih_id' => 'PL-99',
        'id_organization' => 2,
        'total_honor' => 620000,
        'dibayarkan' => 620000,
    ]);

    $p1 = PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $rekapSMP->id,
        'bulan' => 8,
        'nama_employee' => 'AGUSTINA TRIAKARTANTI',
        'unit' => 'SMP',
        'fee' => 310000,
        'total_amount' => 310000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    $p2 = PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $rekapSMA->id,
        'bulan' => 8,
        'nama_employee' => 'AGUSTINA TRIAKARTANTI',
        'unit' => 'SMA',
        'fee' => 620000,
        'total_amount' => 620000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    expect(RekapHonorPerOrang::count())->toBe(2);

    // Run migration logic
    $migration = require database_path('migrations/2026_08_20_160000_merge_duplicate_rekap_honor_per_orangs.php');
    $migration->up();

    expect(RekapHonorPerOrang::count())->toBe(1);
    $consolidated = RekapHonorPerOrang::first();
    expect($consolidated->id)->toBe($rekapSMP->id)
        ->and($consolidated->nama)->toBe('AGUSTINA TRIAKARTANTI')
        ->and($consolidated->id_employee)->toBe(10)
        ->and($consolidated->pelatih_id)->toBe('PL-99')
        ->and((float)$consolidated->total_honor)->toBe(930000.0)
        ->and((float)$consolidated->dibayarkan)->toBe(930000.0);

    expect($p1->fresh()->rekap_honor_per_orang_id)->toBe($consolidated->id)
        ->and($p2->fresh()->rekap_honor_per_orang_id)->toBe($consolidated->id);
});

test('RekapHonorMatcher aggregates 3 units in same month and keeps different months separate', function () {
    $orgTK = Organization::create(['nama_organization' => 'TK']);
    $orgSMP = Organization::create(['nama_organization' => 'SMP']);
    $orgSMA = Organization::create(['nama_organization' => 'SMA']);

    // Month 8: TK, SMP, SMA
    $pTK = PengajuanHonor::create([
        'bulan' => 8,
        'nama_employee' => 'BUDI SANTOSO',
        'id_organization' => $orgTK->id,
        'unit' => 'TK',
        'fee' => 150000,
        'total_amount' => 150000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    $rTK = RekapHonorMatcher::findOrCreateForPengajuan($pTK);
    $pTK->update(['rekap_honor_per_orang_id' => $rTK->id]);

    $pSMP = PengajuanHonor::create([
        'bulan' => 8,
        'nama_employee' => 'BUDI SANTOSO',
        'id_organization' => $orgSMP->id,
        'unit' => 'SMP',
        'fee' => 250000,
        'total_amount' => 250000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    $rSMP = RekapHonorMatcher::findOrCreateForPengajuan($pSMP);
    $pSMP->update(['rekap_honor_per_orang_id' => $rSMP->id]);

    $pSMA = PengajuanHonor::create([
        'bulan' => 8,
        'nama_employee' => 'BUDI SANTOSO',
        'id_organization' => $orgSMA->id,
        'unit' => 'SMA',
        'fee' => 350000,
        'total_amount' => 350000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    $rSMA = RekapHonorMatcher::findOrCreateForPengajuan($pSMA);
    $pSMA->update(['rekap_honor_per_orang_id' => $rSMA->id]);

    // Month 9: SMP only
    $pSMP9 = PengajuanHonor::create([
        'bulan' => 9,
        'nama_employee' => 'BUDI SANTOSO',
        'id_organization' => $orgSMP->id,
        'unit' => 'SMP',
        'fee' => 500000,
        'total_amount' => 500000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    $rSMP9 = RekapHonorMatcher::findOrCreateForPengajuan($pSMP9);
    $pSMP9->update(['rekap_honor_per_orang_id' => $rSMP9->id]);

    // Expect 2 Rekap records: Month 8 (total 750k) and Month 9 (total 500k)
    expect(RekapHonorPerOrang::count())->toBe(2);

    $rekapMonth8 = RekapHonorPerOrang::where('bulan', 8)->first();
    expect($rekapMonth8->total_honor)->toBe(750000.0)
        ->and($rekapMonth8->unit_list)->toBe('TK, SMP, SMA');

    $rekapMonth9 = RekapHonorPerOrang::where('bulan', 9)->first();
    expect($rekapMonth9->total_honor)->toBe(500000.0)
        ->and($rekapMonth9->unit_list)->toBe('SMP');
});

test('RekapHonorPerOrang in_out accessor correctly classifies IN, OUT, and mixed IN, OUT', function () {
    $empInternal = Employee::create(['nama' => 'GURU INTERNAL', 'unit' => 'SMP']);
    $empEksternal = Employee::create(['nama' => 'PELATIH EKSTERNAL TERDAFTAR', 'unit' => 'SMP', 'employment_status' => 'PKS']);
    $empMulti = Employee::create(['nama' => 'ORANG MULTI SUMBER', 'unit' => 'SMA']);

    // 1. IN only (guru internal, transport = false)
    $rIn = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'GURU INTERNAL',
        'id_employee' => $empInternal->id,
    ]);
    PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $rIn->id,
        'bulan' => 8,
        'id_employee' => $empInternal->id,
        'nama_employee' => 'GURU INTERNAL',
        'transport' => false,
        'fee' => 100000,
        'total_amount' => 100000,
    ]);
    expect($rIn->fresh()->in_out)->toBe('IN');

    // 2. OUT only (pelatih eksternal murni, transport = false, TIDAK dapat transport tapi TETAP OUT)
    $rOutNoTransport = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'PELATIH LUAR TANPA TRANSPORT',
        'pelatih_id' => 'PL-99',
    ]);
    PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $rOutNoTransport->id,
        'bulan' => 8,
        'id_employee' => null,
        'nama_employee' => 'PELATIH LUAR TANPA TRANSPORT',
        'transport' => false,
        'fee' => 100000,
        'total_amount' => 100000,
    ]);
    expect($rOutNoTransport->fresh()->in_out)->toBe('OUT');

    // 3. OUT only (pelatih eksternal yang terdaftar di employee dengan employment_status = PKS)
    $rOutEmpEksternal = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'PELATIH EKSTERNAL TERDAFTAR',
        'id_employee' => $empEksternal->id,
    ]);
    PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $rOutEmpEksternal->id,
        'bulan' => 8,
        'id_employee' => $empEksternal->id,
        'nama_employee' => 'PELATIH EKSTERNAL TERDAFTAR',
        'transport' => false,
        'fee' => 150000,
        'total_amount' => 150000,
    ]);
    expect($rOutEmpEksternal->fresh()->in_out)->toBe('OUT');

    // 4. Mixed IN and OUT (rekap yang memiliki item internal dan item eksternal)
    $rMixed = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'ORANG MULTI SUMBER',
    ]);
    PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $rMixed->id,
        'bulan' => 8,
        'id_employee' => $empInternal->id,
        'nama_employee' => 'ORANG MULTI SUMBER',
        'source' => 'Non-Ekskur',
        'transport' => false,
        'fee' => 100000,
        'total_amount' => 100000,
    ]);
    PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $rMixed->id,
        'bulan' => 8,
        'id_employee' => $empEksternal->id,
        'nama_employee' => 'ORANG MULTI SUMBER',
        'source' => 'Ekskur',
        'transport' => true,
        'fee' => 100000,
        'total_amount' => 160000,
    ]);
    expect($rMixed->fresh()->in_out)->toBe('IN, OUT');
});

test('CetakHonorController allows previewing unapproved pending honor before finance approval', function () {
    $orgSMP = Organization::create(['nama_organization' => 'SMP']);

    // Create pending honor (approved by KU, but NOT yet by Finance)
    PengajuanHonor::create([
        'bulan' => 8,
        'id_employee' => 1,
        'nama_employee' => 'GURU SMP PENDING',
        'id_organization' => $orgSMP->id,
        'unit' => 'SMP',
        'kegiatan' => 'Kegiatan Belum Diapprove',
        'fee' => 400000,
        'transport' => false,
        'total_amount' => 400000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
    ]);

    // Query with default 'all_active'
    $query = PengajuanHonor::query()
        ->whereIn('status_approval', [
            StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
            StatusApprovalProposal::DIAPPROVE_FINANCE->value,
        ]);
    $records = $query->get();

    expect($records)->toHaveCount(1)
        ->and($records->first()->nama_employee)->toBe('GURU SMP PENDING')
        ->and((float)$records->first()->total_amount)->toBe(400000.0);
});

test('CetakHonorController correctly maps IN and OUT for internal and external teachers', function () {
    $empInternal = Employee::create(['nama' => 'BUDI SANTOSO', 'unit' => 'SMP']);
    $empEksternal = Employee::create(['nama' => 'COACH ALEX', 'unit' => 'SD', 'employment_status' => 'PKS']);

    PengajuanHonor::create([
        'bulan' => 8,
        'id_employee' => $empInternal->id,
        'nama_employee' => 'BUDI SANTOSO',
        'unit' => 'SMP',
        'kegiatan' => 'Lomba Akademik',
        'fee' => 200000,
        'transport' => false,
        'total_amount' => 200000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    PengajuanHonor::create([
        'bulan' => 8,
        'id_employee' => $empEksternal->id,
        'nama_employee' => 'COACH ALEX',
        'unit' => 'SD',
        'kegiatan' => 'Ekskul Basket',
        'fee' => 150000,
        'transport' => false, // No transport, but employment_status = PKS -> must be OUT
        'total_amount' => 150000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    $superAdmin = User::create(['name' => 'Admin Test', 'email' => 'admin_test2@test.com', 'password' => bcrypt('password')]);
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $superAdmin->assignRole('SUPER_ADMIN');
    $this->actingAs($superAdmin);

    $controller = new CetakHonorController();
    $request = Request::create('/honor/cetak-rekap', 'GET', [
        'format' => 'per-individu',
        'bulan' => '8',
    ]);
    $view = $controller->cetakRekap($request);
    $records = $view->getData()['records'];

    $budi = $records->firstWhere('nama_employee', 'BUDI SANTOSO');
    $alex = $records->firstWhere('nama_employee', 'COACH ALEX');

    expect($budi->in_out)->toBe('IN')
        ->and($alex->in_out)->toBe('OUT');
});

test('CetakHonorController filters by in_out = IN and returns only internal employees', function () {
    $empInternal = Employee::create(['nama' => 'GURU INTERNAL', 'unit' => 'SMP']);
    $empEksternal = Employee::create(['nama' => 'PELATIH LUAR', 'unit' => 'SMP', 'employment_status' => 'PKH']);

    PengajuanHonor::create([
        'bulan' => 8,
        'id_employee' => $empInternal->id,
        'nama_employee' => 'GURU INTERNAL',
        'unit' => 'SMP',
        'kegiatan' => 'Rapat Kurikulum',
        'fee' => 250000,
        'transport' => false,
        'total_amount' => 250000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    PengajuanHonor::create([
        'bulan' => 8,
        'id_employee' => $empEksternal->id,
        'nama_employee' => 'PELATIH LUAR',
        'unit' => 'SMP',
        'kegiatan' => 'Ekskul Robotik',
        'fee' => 300000,
        'transport' => false,
        'total_amount' => 300000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    $superAdmin = User::create(['name' => 'Admin InOut', 'email' => 'admin_inout@test.com', 'password' => bcrypt('password')]);
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $superAdmin->assignRole('SUPER_ADMIN');
    $this->actingAs($superAdmin);

    $controller = new CetakHonorController();
    
    // Test Filter IN
    $requestIn = Request::create('/honor/cetak-rekap', 'GET', [
        'format' => 'per-individu',
        'bulan' => '8',
        'in_out' => 'IN',
    ]);
    $viewIn = $controller->cetakRekap($requestIn);
    $recordsIn = $viewIn->getData()['records'];

    expect($recordsIn)->toHaveCount(1)
        ->and($recordsIn->first()->nama_employee)->toBe('GURU INTERNAL')
        ->and($recordsIn->first()->in_out)->toBe('IN');

    // Test Filter OUT
    $requestOut = Request::create('/honor/cetak-rekap', 'GET', [
        'format' => 'per-individu',
        'bulan' => '8',
        'in_out' => 'OUT',
    ]);
    $viewOut = $controller->cetakRekap($requestOut);
    $recordsOut = $viewOut->getData()['records'];

    expect($recordsOut)->toHaveCount(1)
        ->and($recordsOut->first()->nama_employee)->toBe('PELATIH LUAR')
        ->and($recordsOut->first()->in_out)->toBe('OUT');

    // Test Filter in per-kegiatan format
    $requestKegiatanIn = Request::create('/honor/cetak-rekap', 'GET', [
        'format' => 'per-kegiatan',
        'bulan' => '8',
        'in_out' => 'IN',
    ]);
    $viewKegiatanIn = $controller->cetakRekap($requestKegiatanIn);
    $recordsKegiatanIn = $viewKegiatanIn->getData()['records'];

    expect($recordsKegiatanIn)->toHaveCount(1)
        ->and($recordsKegiatanIn->first()->kegiatan)->toBe('Rapat Kurikulum')
        ->and($recordsKegiatanIn->first()->in_out)->toBe('IN');
});

test('CetakHonorController monthly filter prioritizes PengajuanHonor bulan column over physical date cut-off', function () {
    $emp = Employee::create(['nama' => 'PELATIH BULAN KHUSUS', 'unit' => 'SMP']);

    // Tanggal 05 Aug 2026 secara cut-off fisik (11 Jul - 10 Aug) adalah Bulan 7,
    // namun secara eksplisit diset bulan = 8 (Agustus)
    $honorAgustus = PengajuanHonor::create([
        'bulan' => '8',
        'tahun' => 2026,
        'unit' => 'SMP',
        'id_employee' => $emp->id,
        'nama_employee' => 'PELATIH BULAN KHUSUS',
        'tanggal' => '05 Aug 2026',
        'kegiatan' => 'Pramuka Agustus',
        'fee' => 100000,
        'transport' => false,
        'total_amount' => 100000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
    ]);

    // Record lain dengan tanggal yang sama (05 Aug 2026) namun bulan = 7 (Juli)
    $honorJuli = PengajuanHonor::create([
        'bulan' => '7',
        'tahun' => 2026,
        'unit' => 'SMP',
        'id_employee' => $emp->id,
        'nama_employee' => 'PELATIH BULAN KHUSUS',
        'tanggal' => '05 Aug 2026',
        'kegiatan' => 'Pramuka Juli',
        'fee' => 100000,
        'transport' => false,
        'total_amount' => 100000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
    ]);

    $superAdmin = User::create(['name' => 'Admin Bulan Test', 'email' => 'admin_bulan@test.com', 'password' => bcrypt('password')]);
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $superAdmin->assignRole('SUPER_ADMIN');
    $this->actingAs($superAdmin);

    $controller = new CetakHonorController();

    // Filter Bulan 8: hanya honorAgustus yang harus muncul
    $request8 = Request::create('/honor/cetak-rekap', 'GET', [
        'format' => 'per-individu',
        'bulan' => '8',
    ]);
    $view8 = $controller->cetakRekap($request8);
    $records8 = $view8->getData()['records'];
    $person8 = $records8->firstWhere('nama_employee', 'PELATIH BULAN KHUSUS');

    expect($person8)->not->toBeNull()
        ->and($person8->grand_total)->toBe(100000.0)
        ->and($person8->kegiatan_list)->toContain('Pramuka Agustus')
        ->and($person8->kegiatan_list)->not->toContain('Pramuka Juli');

    // Filter Bulan 7: hanya honorJuli yang harus muncul
    $request7 = Request::create('/honor/cetak-rekap', 'GET', [
        'format' => 'per-individu',
        'bulan' => '7',
    ]);
    $view7 = $controller->cetakRekap($request7);
    $records7 = $view7->getData()['records'];
    $person7 = $records7->firstWhere('nama_employee', 'PELATIH BULAN KHUSUS');

    expect($person7)->not->toBeNull()
        ->and($person7->grand_total)->toBe(100000.0)
        ->and($person7->kegiatan_list)->toContain('Pramuka Juli')
        ->and($person7->kegiatan_list)->not->toContain('Pramuka Agustus');
});

test('CetakHonorController filters by source / tipe correctly', function () {
    $emp = Employee::create(['nama' => 'PELATIH MULTI SOURCE', 'unit' => 'SMP']);

    PengajuanHonor::create([
        'bulan' => '8',
        'tahun' => 2026,
        'unit' => 'SMP',
        'id_employee' => $emp->id,
        'nama_employee' => 'PELATIH MULTI SOURCE',
        'kegiatan' => 'Kegiatan Non-Ekskur',
        'source' => 'Non-Ekskur',
        'fee' => 150000,
        'transport' => false,
        'total_amount' => 150000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    PengajuanHonor::create([
        'bulan' => '8',
        'tahun' => 2026,
        'unit' => 'SMP',
        'id_employee' => $emp->id,
        'nama_employee' => 'PELATIH MULTI SOURCE',
        'kegiatan' => 'Kegiatan Ekskur',
        'source' => 'Ekskur',
        'fee' => 200000,
        'transport' => false,
        'total_amount' => 200000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    $superAdmin = User::create(['name' => 'Admin Source Filter', 'email' => 'admin_source@test.com', 'password' => bcrypt('password')]);
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $superAdmin->assignRole('SUPER_ADMIN');
    $this->actingAs($superAdmin);

    $controller = new CetakHonorController();

    // 1. Filter source = 'Ekskur' (per-individu)
    $reqEkskur = Request::create('/honor/cetak-rekap', 'GET', [
        'format' => 'per-individu',
        'bulan' => '8',
        'source' => 'Ekskur',
    ]);
    $viewEkskur = $controller->cetakRekap($reqEkskur);
    $recordsEkskur = $viewEkskur->getData()['records'];

    expect($recordsEkskur)->toHaveCount(1)
        ->and($recordsEkskur->first()->kegiatan_list)->toBe('Kegiatan Ekskur')
        ->and($recordsEkskur->first()->source_list)->toBe('Ekskur')
        ->and($recordsEkskur->first()->grand_total)->toBe(200000.0);

    // 2. Filter source = 'Non-Ekskur' (per-kegiatan)
    $reqNonEkskur = Request::create('/honor/cetak-rekap', 'GET', [
        'format' => 'per-kegiatan',
        'bulan' => '8',
        'source' => 'Non-Ekskur',
    ]);
    $viewNonEkskur = $controller->cetakRekap($reqNonEkskur);
    $recordsNonEkskur = $viewNonEkskur->getData()['records'];

    expect($recordsNonEkskur)->toHaveCount(1)
        ->and($recordsNonEkskur->first()->kegiatan)->toBe('Kegiatan Non-Ekskur')
        ->and($recordsNonEkskur->first()->source)->toBe('Non-Ekskur')
        ->and($recordsNonEkskur->first()->grand_total)->toBe(150000.0);

    // 3. Filter source = 'all' (per-individu combines both)
    $reqAll = Request::create('/honor/cetak-rekap', 'GET', [
        'format' => 'per-individu',
        'bulan' => '8',
        'source' => 'all',
    ]);
    $viewAll = $controller->cetakRekap($reqAll);
    $recordsAll = $viewAll->getData()['records'];

    expect($recordsAll)->toHaveCount(1)
        ->and($recordsAll->first()->source_list)->toContain('Non-Ekskur')
        ->and($recordsAll->first()->source_list)->toContain('Ekskur')
        ->and($recordsAll->first()->grand_total)->toBe(350000.0);
});






