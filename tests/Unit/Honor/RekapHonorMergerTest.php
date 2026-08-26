<?php

use App\Enums\StatusApprovalProposal;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\RekapHonorPerOrang;
use App\Utils\Honor\RekapHonorMerger;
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
        $table->string('nama')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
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
        $table->integer('bulan')->nullable();
        $table->integer('tahun')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->double('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(false);
        $table->double('total_amount', 15, 2)->default(0);
        $table->string('status_approval')->default(StatusApprovalProposal::DIAPPROVE_FINANCE->value);
        $table->string('source')->default('Non-Ekskur');
        $table->timestamps();
    });
});

test('RekapHonorMerger successfully merges typo duplicate into target rekap and aggregates total amount', function () {
    $target = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'BUDI SANTOSO',
        'total_honor' => 200000,
    ]);

    $sourceTypo = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'BUDI SANTOZO',
        'total_honor' => 300000,
    ]);

    $ph1 = PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $target->id,
        'bulan' => 8,
        'nama_employee' => 'BUDI SANTOSO',
        'unit' => 'SMP',
        'fee' => 200000,
        'total_amount' => 200000,
    ]);

    $ph2 = PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $sourceTypo->id,
        'bulan' => 8,
        'nama_employee' => 'BUDI SANTOZO',
        'unit' => 'SMA',
        'fee' => 300000,
        'total_amount' => 300000,
    ]);

    $result = RekapHonorMerger::merge($target, [$sourceTypo]);

    expect($result->id)->toBe($target->id)
        ->and((float)$result->total_honor)->toBe(500000.0)
        ->and(RekapHonorPerOrang::find($sourceTypo->id))->toBeNull()
        ->and(RekapHonorPerOrang::count())->toBe(1);

    expect($ph1->fresh()->rekap_honor_per_orang_id)->toBe($target->id)
        ->and($ph2->fresh()->rekap_honor_per_orang_id)->toBe($target->id);
});

test('RekapHonorMerger auto-enriches missing id_employee, pelatih_id, and id_organization from sources', function () {
    $emp = Employee::create(['nama' => 'ALEXANDER BUDI', 'unit' => 'SD']);
    $org = Organization::create(['nama_organization' => 'SD']);

    // Target has no id_employee, no pelatih_id
    $target = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'ALEX',
        'id_employee' => null,
        'pelatih_id' => null,
        'id_organization' => null,
        'total_honor' => 150000,
    ]);

    // Source 1 has pelatih_id
    $source1 = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'COACH ALEX',
        'id_employee' => null,
        'pelatih_id' => 'PL-99',
        'id_organization' => $org->id,
        'total_honor' => 250000,
    ]);

    // Source 2 has id_employee
    $source2 = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'ALEXANDER',
        'id_employee' => $emp->id,
        'pelatih_id' => null,
        'id_organization' => $org->id,
        'total_honor' => 200000,
    ]);

    $result = RekapHonorMerger::merge($target, [$source1, $source2], 'ALEXANDER BUDI');

    expect($result->nama)->toBe('ALEXANDER BUDI')
        ->and($result->id_employee)->toBe($emp->id)
        ->and($result->pelatih_id)->toBe('PL-99')
        ->and($result->id_organization)->toBe($org->id)
        ->and(RekapHonorPerOrang::count())->toBe(1);
});

test('RekapHonorMerger accumulates dibayarkan and concatenates notes properly', function () {
    $target = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'AGUS',
        'total_honor' => 300000,
        'dibayarkan' => 100000,
        'tanggal_dibayarkan' => '2026-08-10',
        'catatan' => 'Transfer termin 1',
    ]);

    $source = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'AGUSTINUS',
        'total_honor' => 200000,
        'dibayarkan' => 200000,
        'tanggal_dibayarkan' => '2026-08-15',
        'catatan' => 'Pelunasan tambahan',
    ]);

    $result = RekapHonorMerger::merge($target, [$source]);

    expect((float)$result->dibayarkan)->toBe(300000.0)
        ->and((string)$result->tanggal_dibayarkan)->toContain('2026-08-10')
        ->and($result->catatan)->toBe('Transfer termin 1; Pelunasan tambahan');
});

test('RekapHonorMerger throws exception when merging across different months', function () {
    $targetJuli = RekapHonorPerOrang::create([
        'bulan' => 7,
        'nama' => 'BUDI SANTOSO',
    ]);

    $sourceAgustus = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'BUDI SANTOZO',
    ]);

    expect(fn() => RekapHonorMerger::merge($targetJuli, [$sourceAgustus]))
        ->toThrow(InvalidArgumentException::class);
});

test('RekapHonorMerger returns target unchanged when source is empty or same as target', function () {
    $target = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'BUDI SANTOSO',
        'total_honor' => 200000,
    ]);

    $result = RekapHonorMerger::merge($target, []);
    expect($result->id)->toBe($target->id);

    $resultSelf = RekapHonorMerger::merge($target, [$target]);
    expect($resultSelf->id)->toBe($target->id);
});

test('CetakHonorController renders single combined row with official name after RekapHonorMerger::merge', function () {
    $target = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'BUDI SANTOSO',
        'total_honor' => 200000,
    ]);

    $sourceTypo = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'BUDI SANTOZO',
        'total_honor' => 300000,
    ]);

    PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $target->id,
        'bulan' => 8,
        'nama_employee' => 'BUDI SANTOSO',
        'unit' => 'SMP',
        'kegiatan' => 'Lomba Matematika',
        'fee' => 200000,
        'total_amount' => 200000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    PengajuanHonor::create([
        'rekap_honor_per_orang_id' => $sourceTypo->id,
        'bulan' => 8,
        'nama_employee' => 'BUDI SANTOZO',
        'unit' => 'SMA',
        'kegiatan' => 'Lomba Fisika',
        'fee' => 300000,
        'total_amount' => 300000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    // Perform Merge
    RekapHonorMerger::merge($target, [$sourceTypo]);

    // Check CetakHonorController output
    $superAdmin = \App\Models\User::create(['name' => 'Admin Merge', 'email' => 'admin_merge@test.com', 'password' => bcrypt('password')]);
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $superAdmin->assignRole('SUPER_ADMIN');
    $this->actingAs($superAdmin);

    $controller = new \App\Http\Controllers\Cetak\CetakHonorController();
    $request = \Illuminate\Http\Request::create('/honor/cetak-rekap', 'GET', [
        'format' => 'per-individu',
        'bulan' => '8',
    ]);
    $view = $controller->cetakRekap($request);
    $records = $view->getData()['records'];

    // Harus hanya ada 1 baris rekap untuk BUDI SANTOSO dengan grand_total 500.000 dan unit gabungan SMP, SMA
    expect($records)->toHaveCount(1)
        ->and($records->first()->nama_employee)->toBe('BUDI SANTOSO')
        ->and((float)$records->first()->grand_total)->toBe(500000.0)
        ->and($records->first()->unit)->toBe('SMP, SMA')
        ->and($records->first()->kegiatan_list)->toContain('Lomba Matematika')
        ->and($records->first()->kegiatan_list)->toContain('Lomba Fisika');
});
