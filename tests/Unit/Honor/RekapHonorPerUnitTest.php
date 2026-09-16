<?php

use App\Enums\Bulan;
use App\Enums\StatusApprovalProposal;
use App\Filament\Pages\Honor\RekapHonorPerUnit;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\User;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('pengajuan_honors');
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

    Schema::dropIfExists('employee');
    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama')->nullable();
        $table->string('unit')->nullable();
        $table->string('employment_status')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('organization');
    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->boolean('tampilkan_di_filter')->default(true);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::dropIfExists('tahun_pelajaran');
    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran', 9)->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::dropIfExists('fee_transports');
    Schema::create('fee_transports', function (Blueprint $table) {
        $table->id();
        $table->double('jumlah', 15, 2)->default(60000);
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
});

test('RekapHonorPerUnit navigation access policy works for authorized roles', function () {
    $roles = ['KEUANGAN', 'PLH', 'SUPER_ADMIN'];
    foreach ($roles as $roleName) {
        Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
    }

    $financeUser = User::factory()->create(['id' => 101]);
    $financeUser->assignRole('KEUANGAN');
    $this->actingAs($financeUser);
    expect(RekapHonorPerUnit::shouldRegisterNavigation())->toBeTrue();

    $regularUser = User::factory()->create(['id' => 102]);
    $this->actingAs($regularUser);
    expect(RekapHonorPerUnit::shouldRegisterNavigation())->toBeFalse();
});

test('TahunPelajaran model helper methods work correctly', function () {
    \App\Models\TahunPelajaran::create([
        'id' => 1,
        'tahun_pelajaran' => '2025/2026',
        'is_active' => false,
    ]);
    $activeTp = \App\Models\TahunPelajaran::create([
        'id' => 2,
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    expect(\App\Models\TahunPelajaran::getActive()->id)->toBe(2)
        ->and($activeTp->getStartYear())->toBe(2026)
        ->and($activeTp->getEndYear())->toBe(2027);
});

test('RekapHonorPerUnit table is configured with active TahunPelajaran filter and academic year ordering', function () {
    \App\Models\TahunPelajaran::create([
        'id' => 1,
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $page = new RekapHonorPerUnit();
    $table = $page->table(Table::make($page));

    // Must be unpaginated so all units across all months are fully displayed
    expect($table->isPaginated())->toBeFalse();

    // Default group must be bulan
    expect($table->getDefaultGroup()->getId())->toBe('bulan');

    // Filter tahun_pelajaran_id must default to active TahunPelajaran
    $tpFilter = $table->getFilter('tahun_pelajaran_id');
    expect($tpFilter)->not->toBeNull()
        ->and($tpFilter->getDefaultState())->toBe(1);

    // Filter bulan must use academic year options (starts with Juli / 7)
    $bulanFilter = $table->getFilter('bulan');
    expect($bulanFilter)->not->toBeNull();
    $bulanOptions = $bulanFilter->getOptions();
    $keys = array_keys($bulanOptions);
    expect($keys[0])->toBe(Bulan::Juli->value)
        ->and(end($keys))->toBe(Bulan::Juni->value);
});

test('subquery aggregates in_amount, out_amount, and total_amount accurately and orders Juli to Juni', function () {
    $empSMA = \App\Models\Employee::create(['nama' => 'GURU SMA', 'unit' => 'SMA']);
    $empSMP = \App\Models\Employee::create(['nama' => 'GURU SMP', 'unit' => 'SMP']);
    $empTK = \App\Models\Employee::create(['nama' => 'GURU TK', 'unit' => 'TK']);
    $empEksternal = \App\Models\Employee::create(['nama' => 'PELATIH EKSTERNAL DI SD', 'unit' => 'SD', 'employment_status' => 'PKS']);

    // Create pengajuan honor records for different months and units
    PengajuanHonor::create([
        'bulan' => '7', // Juli
        'tahun' => 2026,
        'unit' => 'SMA',
        'id_employee' => $empSMA->id,
        'fee' => 100000,
        'transport' => 0,
        'total_amount' => 100000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    PengajuanHonor::create([
        'bulan' => '7', // Juli
        'tahun' => 2026,
        'unit' => 'SMA',
        'id_employee' => null,
        'fee' => 200000,
        'transport' => 1,
        'total_amount' => 260000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    PengajuanHonor::create([
        'bulan' => '8', // Agustus
        'tahun' => 2026,
        'unit' => 'SMP',
        'id_employee' => $empSMP->id,
        'fee' => 150000,
        'transport' => 0,
        'total_amount' => 150000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    // Eksternal di SD tanpa transport (transport = 0) -> TETAP masuk out_amount!
    PengajuanHonor::create([
        'bulan' => '8', // Agustus
        'tahun' => 2026,
        'unit' => 'SD',
        'id_employee' => $empEksternal->id,
        'fee' => 200000,
        'transport' => 0,
        'total_amount' => 200000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    PengajuanHonor::create([
        'bulan' => '1', // Januari (second semester)
        'tahun' => 2027,
        'unit' => 'TK',
        'id_employee' => $empTK->id,
        'fee' => 120000,
        'transport' => 0,
        'total_amount' => 120000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    // Record that is NOT yet approved by KU or Finance (e.g. DRAFT/DIAJUKAN) -> should NOT appear
    PengajuanHonor::create([
        'bulan' => '8',
        'tahun' => 2026,
        'unit' => 'SD',
        'id_employee' => $empSMP->id,
        'fee' => 500000,
        'transport' => 0,
        'total_amount' => 500000,
        'status_approval' => StatusApprovalProposal::DIAJUKAN->value,
    ]);

    $subquery = DB::table('pengajuan_honors')
        ->leftJoin('employee', 'pengajuan_honors.id_employee', '=', 'employee.id')
        ->whereIn('pengajuan_honors.status_approval', [
            StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
            StatusApprovalProposal::DIAPPROVE_FINANCE->value
        ])
        ->select([
            'pengajuan_honors.bulan',
            'pengajuan_honors.tahun',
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
            DB::raw("COALESCE(pengajuan_honors.tahun, '') || '-' || pengajuan_honors.bulan || '-' || COALESCE(pengajuan_honors.unit, '') as id")
        ])
        ->groupBy('pengajuan_honors.bulan', 'pengajuan_honors.tahun', 'pengajuan_honors.unit');

    $records = PengajuanHonor::query()->fromSub($subquery, 'rekap_honor_sub')
        ->orderByRaw("CASE WHEN (bulan + 0) >= 7 THEN (bulan + 0) - 6 ELSE (bulan + 0) + 6 END ASC")
        ->get();

    // 4 unique month-unit groups: Juli SMA, Agustus SD, Agustus SMP, Januari TK
    expect($records)->toHaveCount(4);

    // 1st record: Juli (7) SMA
    expect((string)$records[0]->bulan)->toBe('7')
        ->and($records[0]->unit)->toBe('SMA')
        ->and((float)$records[0]->in_amount)->toBe(100000.0)
        ->and((float)$records[0]->out_amount)->toBe(260000.0)
        ->and((float)$records[0]->total_amount)->toBe(360000.0);

    // Agustus records (ordered by month 8)
    $sdRecord = $records->firstWhere('unit', 'SD');
    expect((string)$sdRecord->bulan)->toBe('8')
        ->and((float)$sdRecord->in_amount)->toBe(0.0)
        ->and((float)$sdRecord->out_amount)->toBe(200000.0)
        ->and((float)$sdRecord->total_amount)->toBe(200000.0);

    $smpRecord = $records->firstWhere('unit', 'SMP');
    expect((string)$smpRecord->bulan)->toBe('8')
        ->and((float)$smpRecord->in_amount)->toBe(150000.0)
        ->and((float)$smpRecord->out_amount)->toBe(0.0)
        ->and((float)$smpRecord->total_amount)->toBe(150000.0);

    // Januari (1) TK
    $tkRecord = $records->firstWhere('unit', 'TK');
    expect((string)$tkRecord->bulan)->toBe('1')
        ->and((float)$tkRecord->in_amount)->toBe(120000.0)
        ->and((float)$tkRecord->out_amount)->toBe(0.0)
        ->and((float)$tkRecord->total_amount)->toBe(120000.0);
});

test('CetakHonorController sorts per-individu records by nama_employee ascending', function () {
    $superAdmin = User::create(['name' => 'Admin', 'email' => 'admin_test@test.com', 'password' => bcrypt('password')]);
    $role = Role::firstOrCreate(['name' => 'SUPER_ADMIN']);
    $superAdmin->assignRole($role);

    PengajuanHonor::create([
        'nama_employee' => 'ZACKY AHMAD',
        'unit' => 'SMA',
        'bulan' => '8',
        'kegiatan' => 'Lomba Z',
        'fee' => 100000,
        'total_amount' => 100000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    PengajuanHonor::create([
        'nama_employee' => 'ANDI KURNIAWAN',
        'unit' => 'SD',
        'bulan' => '8',
        'kegiatan' => 'Lomba A',
        'fee' => 200000,
        'total_amount' => 200000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    PengajuanHonor::create([
        'nama_employee' => 'BUDI SANTOSO',
        'unit' => 'SMP',
        'bulan' => '8',
        'kegiatan' => 'Lomba B',
        'fee' => 150000,
        'total_amount' => 150000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    $request = \Illuminate\Http\Request::create('/honor/cetak-rekap', 'GET', [
        'format' => 'per-individu',
        'bulan' => '8',
    ]);

    $this->actingAs($superAdmin);
    $controller = new \App\Http\Controllers\Cetak\CetakHonorController();
    $view = $controller->cetakRekap($request);

    $records = $view->getData()['records'];
    expect($records[0]->nama_employee)->toBe('ANDI KURNIAWAN')
        ->and($records[1]->nama_employee)->toBe('BUDI SANTOSO')
        ->and($records[2]->nama_employee)->toBe('ZACKY AHMAD');
});

test('RekapHonorPerUnit page table query executes without ambiguous column errors when joining employee table', function () {
    $emp = \App\Models\Employee::create(['nama' => 'Test Employee', 'unit' => 'SMA']);

    PengajuanHonor::create([
        'bulan' => '7',
        'tahun' => 2026,
        'unit' => 'SMA',
        'id_employee' => $emp->id,
        'fee' => 100000,
        'transport' => 0,
        'total_amount' => 100000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    $page = new RekapHonorPerUnit();
    $table = $page->table(Table::make($page));
    $query = $table->getQuery();

    // Ensure the query can execute and fetch records without SQL column ambiguity
    $results = $query->get();
    expect($results)->toHaveCount(1)
        ->and($results[0]->unit)->toBe('SMA')
        ->and($results[0]->id)->toBe('2026-7-SMA');
});

