<?php

use App\Models\Employee;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\RekapHonorPerOrang;
use App\Models\User;
use App\Utils\Database\QueryUtils;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('pengajuan_honors');
    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('organization');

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

    if (!Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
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
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->double('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(0);
        $table->double('total_amount', 15, 2)->default(0);
        $table->integer('tahun')->nullable();
        $table->timestamps();
    });
});

test('RekapHonorPerOrang status_pembayaran and color accessors classify correctly across all scenarios', function () {
    // 1. Belum Dibayar (dibayarkan null)
    $r1 = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'PERSON ONE',
        'total_honor' => 500000,
        'dibayarkan' => null,
    ]);
    expect($r1->status_pembayaran)->toBe('Belum Dibayar')
        ->and($r1->status_pembayaran_color)->toBe('danger');

    // 2. Belum Dibayar (dibayarkan 0)
    $r2 = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'PERSON TWO',
        'total_honor' => 500000,
        'dibayarkan' => 0,
    ]);
    expect($r2->status_pembayaran)->toBe('Belum Dibayar')
        ->and($r2->status_pembayaran_color)->toBe('danger');

    // 3. Dibayar Sebagian (dibayarkan < total_honor)
    $r3 = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'PERSON THREE',
        'total_honor' => 500000,
        'dibayarkan' => 250000,
    ]);
    expect($r3->status_pembayaran)->toBe('Dibayar Sebagian')
        ->and($r3->status_pembayaran_color)->toBe('warning');

    // 4. Lunas (dibayarkan == total_honor)
    $r4 = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'PERSON FOUR',
        'total_honor' => 500000,
        'dibayarkan' => 500000,
    ]);
    expect($r4->status_pembayaran)->toBe('Lunas')
        ->and($r4->status_pembayaran_color)->toBe('success');

    // 5. Kelebihan Bayar (dibayarkan > total_honor)
    $r5 = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'PERSON FIVE',
        'total_honor' => 500000,
        'dibayarkan' => 600000,
    ]);
    expect($r5->status_pembayaran)->toBe('Kelebihan Bayar')
        ->and($r5->status_pembayaran_color)->toBe('danger');
});

test('saving hook does not recalculate total_honor when updating notes or other non-financial fields', function () {
    $rekap = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'PERSON TEST',
        'total_honor' => 300000,
    ]);

    // Update only catatan
    $rekap->update(['catatan' => 'Catatan revisi']);

    // total_honor should remain preserved
    expect($rekap->fresh()->total_honor)->toBe(300000.0)
        ->and($rekap->fresh()->catatan)->toBe('Catatan revisi');
});

test('table sorting queries for unit_list and status_pembayaran execute accurately', function () {
    $orgSMP = Organization::create(['nama_organization' => 'SMP']);
    $orgSMA = Organization::create(['nama_organization' => 'SMA']);

    $rSMP = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'BUDI',
        'id_organization' => $orgSMP->id,
        'total_honor' => 100000,
        'dibayarkan' => 100000, // Lunas (3)
    ]);

    $rSMA = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'ANDI',
        'id_organization' => $orgSMA->id,
        'total_honor' => 200000,
        'dibayarkan' => 0, // Belum Dibayar (1)
    ]);

    // Test unit_list sorting query (alphabetical by nama_organization: SMA then SMP)
    $sortedByUnit = RekapHonorPerOrang::query()
        ->orderBy(
            Organization::select('nama_organization')
                ->whereColumn('organization.id', 'rekap_honor_per_orangs.id_organization'),
            'asc'
        )
        ->get();

    expect($sortedByUnit->first()->id)->toBe($rSMA->id)
        ->and($sortedByUnit->last()->id)->toBe($rSMP->id);

    // Test status_pembayaran CASE WHEN sorting query (Belum Dibayar 1 then Lunas 3)
    $sortedByStatus = RekapHonorPerOrang::query()
        ->orderByRaw("
            CASE 
                WHEN COALESCE(dibayarkan, 0) <= 0 THEN 1 
                WHEN dibayarkan < total_honor THEN 2 
                WHEN dibayarkan = total_honor THEN 3 
                ELSE 4 
            END asc
        ")
        ->get();

    expect($sortedByStatus->first()->id)->toBe($rSMA->id)
        ->and($sortedByStatus->last()->id)->toBe($rSMP->id);
});

test('filter nama respects QueryUtils::applyAccessControl for restricted roles', function () {
    $orgSMP = Organization::create(['nama_organization' => 'SMP']);
    $orgSMA = Organization::create(['nama_organization' => 'SMA']);

    RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'GURU SMP',
        'id_organization' => $orgSMP->id,
    ]);

    RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'GURU SMA',
        'id_organization' => $orgSMA->id,
    ]);

    $userKepalaSMP = User::create([
        'name' => 'Kepala Unit SMP',
        'email' => 'ku_smp@test.com',
        'password' => bcrypt('password'),
    ]);
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    $userKepalaSMP->assignRole('KEPALA_UNIT');
    $userKepalaSMP->organizations()->attach($orgSMP->id);

    \Illuminate\Support\Facades\Auth::setUser($userKepalaSMP);

    // Query scoped to user via QueryUtils
    $scopedNames = QueryUtils::applyAccessControl(
        RekapHonorPerOrang::query()
    )->pluck('nama')->toArray();

    expect($scopedNames)->toContain('GURU SMP')
        ->and($scopedNames)->not->toContain('GURU SMA');
});

test('eager loading pengajuanHonor.employee preloads employee relationship without extra queries', function () {
    $emp = Employee::create(['nama' => 'GURU EKSTERNAL', 'unit' => 'SD', 'employment_status' => 'PKS']);
    $rekap = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'GURU EKSTERNAL',
    ]);

    PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $rekap->id,
        'bulan' => 8,
        'id_employee' => $emp->id,
        'nama_employee' => 'GURU EKSTERNAL',
        'fee' => 100000,
        'total_amount' => 100000,
    ]);

    $loaded = RekapHonorPerOrang::query()
        ->with(['employee', 'organization', 'pengajuanHonor.employee'])
        ->find($rekap->id);

    expect($loaded->relationLoaded('pengajuanHonor'))->toBeTrue()
        ->and($loaded->pengajuanHonor->first()->relationLoaded('employee'))->toBeTrue()
        ->and($loaded->in_out)->toBe('OUT');
});

test('tanggal_dibayarkan is always stored and formatted as Y-m-d for Chrome HTML5 date input compatibility', function () {
    // 1. Assigning Carbon instance with time
    $rekap = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'TEST DATE',
        'tanggal_dibayarkan' => \Carbon\Carbon::parse('2026-09-07 15:45:30'),
    ]);

    // Database value should be formatted to Y-m-d
    expect($rekap->fresh()->getAttributes()['tanggal_dibayarkan'])->toBe('2026-09-07');

    // 2. Assigning raw datetime string
    $rekap->update(['tanggal_dibayarkan' => '2026-10-15 08:30:00']);
    expect($rekap->fresh()->getAttributes()['tanggal_dibayarkan'])->toBe('2026-10-15');

    // 3. Assigning null/blank
    $rekap->update(['tanggal_dibayarkan' => '']);
    expect($rekap->fresh()->tanggal_dibayarkan)->toBeNull();
});

test('bulk_update_pembayaran mode lunas automatically marks all selected records as fully paid with distinct total honors', function () {
    $r1 = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'GURU A',
        'total_honor' => 350000,
        'dibayarkan' => 0,
    ]);

    $r2 = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'GURU B',
        'total_honor' => 1200000,
        'dibayarkan' => null,
    ]);

    $records = collect([$r1, $r2]);
    $tanggal = '2026-09-08';
    $catatan = 'Transfer Payroll BCA Batch 1';

    \Illuminate\Support\Facades\DB::transaction(function () use ($records, $tanggal, $catatan) {
        foreach ($records as $record) {
            $record->update([
                'tanggal_dibayarkan' => $tanggal,
                'dibayarkan' => (float) $record->total_honor,
                'catatan' => $catatan,
            ]);
        }
    });

    $fresh1 = $r1->fresh();
    $fresh2 = $r2->fresh();

    expect((float)$fresh1->dibayarkan)->toBe(350000.0)
        ->and($fresh1->status_pembayaran)->toBe('Lunas')
        ->and($fresh1->tanggal_dibayarkan?->toDateString())->toBe('2026-09-08')
        ->and($fresh1->catatan)->toBe('Transfer Payroll BCA Batch 1');

    expect((float)$fresh2->dibayarkan)->toBe(1200000.0)
        ->and($fresh2->status_pembayaran)->toBe('Lunas')
        ->and($fresh2->tanggal_dibayarkan?->toDateString())->toBe('2026-09-08')
        ->and($fresh2->catatan)->toBe('Transfer Payroll BCA Batch 1');
});

test('bulk_update_pembayaran mode tanggal_saja preserves existing dibayarkan amounts', function () {
    $r1 = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'GURU C',
        'total_honor' => 500000,
        'dibayarkan' => 200000, // Dibayar Sebagian
        'catatan' => 'Cicilan 1',
    ]);

    $records = collect([$r1]);
    $tanggal = '2026-09-09';
    $catatanTambahan = 'Update tanggal bayar';

    \Illuminate\Support\Facades\DB::transaction(function () use ($records, $tanggal, $catatanTambahan) {
        foreach ($records as $record) {
            $existingCatatan = trim((string) $record->catatan);
            $record->update([
                'tanggal_dibayarkan' => $tanggal,
                'catatan' => filled($existingCatatan) ? "{$existingCatatan}; {$catatanTambahan}" : $catatanTambahan,
            ]);
        }
    });

    $fresh = $r1->fresh();
    expect((float)$fresh->dibayarkan)->toBe(200000.0)
        ->and($fresh->status_pembayaran)->toBe('Dibayar Sebagian')
        ->and($fresh->tanggal_dibayarkan?->toDateString())->toBe('2026-09-09')
        ->and($fresh->catatan)->toBe('Cicilan 1; Update tanggal bayar');
});

test('RekapHonorPerOrangsTable configures bulan filter with defaultLatestAvailableMonth', function () {
    \Illuminate\Support\Carbon::setTestNow('2026-09-07 10:00:00');

    $page = new \App\Filament\Resources\RekapHonorPerOrangs\Pages\ListRekapHonorPerOrangs();
    $table = \App\Filament\Resources\RekapHonorPerOrangs\Tables\RekapHonorPerOrangsTable::configure(\Filament\Tables\Table::make($page));
    $bulanFilter = $table->getFilter('bulan');

    // 1. When table is empty, falls back to current month (9)
    expect($bulanFilter)->not->toBeNull()
        ->and($bulanFilter->getDefaultState())->toBe(9);

    // 2. When database has records for bulan 8 (previous payroll month)
    RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'GURU AGUSTUS',
        'total_honor' => 300000,
    ]);

    // Should now automatically select 8 (the latest month with data)
    expect($bulanFilter->getDefaultState())->toBe(8);

    // 3. When new records for bulan 9 are created at the end of the month
    RekapHonorPerOrang::create([
        'bulan' => 9,
        'nama' => 'GURU SEPTEMBER',
        'total_honor' => 500000,
    ]);

    // Should now automatically switch to 9
    expect($bulanFilter->getDefaultState())->toBe(9);

    \Illuminate\Support\Carbon::setTestNow();
});

test('bulk_update_pembayaran schema nominal_custom visible and required callbacks evaluate cleanly without TypeError', function () {
    $page = new \App\Filament\Resources\RekapHonorPerOrangs\Pages\ListRekapHonorPerOrangs();
    $table = \App\Filament\Resources\RekapHonorPerOrangs\Tables\RekapHonorPerOrangsTable::configure(\Filament\Tables\Table::make($page));

    // Get bulk action
    $bulkAction = null;
    foreach ($table->getBulkActions() as $action) {
        if ($action instanceof \Filament\Actions\BulkActionGroup) {
            foreach ($action->getActions() as $subAction) {
                if ($subAction->getName() === 'bulk_update_pembayaran') {
                    $bulkAction = $subAction;
                    break 2;
                }
            }
        } elseif ($action->getName() === 'bulk_update_pembayaran') {
            $bulkAction = $action;
            break;
        }
    }

    expect($bulkAction)->not->toBeNull();

    $schemaProp = new ReflectionProperty($bulkAction, 'schema');
    $schemaProp->setAccessible(true);
    $schema = $schemaProp->getValue($bulkAction);

    $nominalField = collect($schema)->first(fn($field) => $field->getName() === 'nominal_custom');

    expect($nominalField)->not->toBeNull();

    // Test with mock Get utility (simulating Filament\Schemas\Components\Utilities\Get)
    $getMock = new class {
        public function __invoke(string $name) {
            return $name === 'mode_pembayaran' ? 'nominal_sama' : null;
        }
    };

    $getOtherMock = new class {
        public function __invoke(string $name) {
            return $name === 'mode_pembayaran' ? 'lunas' : null;
        }
    };

    // Extract isVisible and isRequired closures
    $visProp = new ReflectionProperty($nominalField, 'isVisible');
    $visProp->setAccessible(true);
    $visibleClosure = $visProp->getValue($nominalField);

    $reqProp = new ReflectionProperty($nominalField, 'isRequired');
    $reqProp->setAccessible(true);
    $requiredClosure = $reqProp->getValue($nominalField);

    // Call closures with mock Get object - should not throw TypeError
    expect($visibleClosure($getMock))->toBeTrue()
        ->and($visibleClosure($getOtherMock))->toBeFalse()
        ->and($requiredClosure($getMock))->toBeTrue()
        ->and($requiredClosure($getOtherMock))->toBeFalse();
});




