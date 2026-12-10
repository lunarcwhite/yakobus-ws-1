<?php

use App\Models\MasterFeeBimbinganKhusus;
use App\Services\SyncMasterFeeBimbinganKhususFromApi;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config([
        'app.ws2_url' => 'https://ws2-test.test/api',
        'app.ws2_api_key' => 'test-ws2-key',
    ]);

    Schema::dropIfExists('master_fee_bimbingan_khusus');
    Schema::dropIfExists('organization');

    Schema::create('organization', function (Blueprint $table): void {
        $table->id();
        $table->string('nama_organization');
        $table->timestamps();
    });

    DB::table('organization')->insert([
        ['id' => 1, 'nama_organization' => 'SMA'],
        ['id' => 2, 'nama_organization' => 'SMP'],
    ]);

    (require database_path('migrations/2026_11_10_000002_create_master_fee_bimbingan_khusus_table.php'))->up();
    (require database_path('migrations/2026_12_10_000001_add_binsus_id_unit_id_to_master_fee_bimbingan_khusus_table.php'))->up();
});

test('SyncMasterFeeBimbinganKhususFromApi successfully fetches and upserts master fee from WS-2', function () {
    Http::fake([
        'https://ws2-test.test/api/master-binsus' => Http::response([
            'success' => true,
            'data' => [
                [
                    'id' => 'binsus-101',
                    'nama_binsus' => 'Ekonomi',
                    'unit' => ['id' => 'unit-sma', 'nama' => 'SMA', 'kode' => 'SMA'],
                    'is_active' => true,
                ],
                [
                    'id' => 'binsus-102',
                    'nama_binsus' => 'Matematika',
                    'unit' => ['id' => 'unit-smp', 'nama' => 'SMP', 'kode' => 'SMP'],
                    'is_active' => true,
                ],
            ],
        ], 200),
    ]);

    MasterFeeBimbinganKhusus::create([
        'binsus_id' => 'binsus-101',
        'unit_id' => 'unit-sma',
        'id_organization' => 1,
        'nama_kegiatan' => 'Ekonomi',
        'fee_pertemuan' => 180000,
        'fee_alternate' => 75000,
        'is_active' => true,
    ]);

    $result = SyncMasterFeeBimbinganKhususFromApi::execute();

    expect($result['success'])->toBeTrue()
        ->and($result['synced'])->toBe(2)
        ->and($result['total_in_api'])->toBe(2);

    $fee101 = MasterFeeBimbinganKhusus::where('binsus_id', 'binsus-101')->first();
    expect((float) $fee101->fee_pertemuan)->toBe(180000.0)
        ->and((float) $fee101->fee_alternate)->toBe(75000.0)
        ->and($fee101->id_organization)->toBe(1);

    $fee102 = MasterFeeBimbinganKhusus::where('binsus_id', 'binsus-102')->first();
    expect($fee102)->not->toBeNull()
        ->and($fee102->nama_kegiatan)->toBe('Matematika')
        ->and($fee102->unit_id)->toBe('unit-smp')
        ->and($fee102->id_organization)->toBe(2)
        ->and((float) $fee102->fee_pertemuan)->toBe(0.0)
        ->and((float) $fee102->fee_alternate)->toBe(0.0);
});

test('SyncMasterFeeBimbinganKhususFromApi re-sync updates name and active flag without overwriting local fees', function () {
    MasterFeeBimbinganKhusus::create([
        'binsus_id' => 'binsus-201',
        'unit_id' => 'unit-sma',
        'id_organization' => 1,
        'nama_kegiatan' => 'Nama Lama',
        'fee_pertemuan' => 150000,
        'fee_alternate' => 60000,
        'is_active' => true,
    ]);

    Http::fake([
        'https://ws2-test.test/api/master-binsus' => Http::response([
            'data' => [
                [
                    'id' => 'binsus-201',
                    'nama_binsus' => 'Nama Baru',
                    'unit' => ['id' => 'unit-sma', 'nama' => 'SMA'],
                    'is_active' => false,
                ],
            ],
        ], 200),
    ]);

    $result = SyncMasterFeeBimbinganKhususFromApi::execute();

    expect($result['success'])->toBeTrue()
        ->and($result['synced'])->toBe(1);

    $fee = MasterFeeBimbinganKhusus::where('binsus_id', 'binsus-201')->first();
    expect($fee->nama_kegiatan)->toBe('Nama Baru')
        ->and($fee->is_active)->toBeFalse()
        ->and((float) $fee->fee_pertemuan)->toBe(150000.0)
        ->and((float) $fee->fee_alternate)->toBe(60000.0);
});
