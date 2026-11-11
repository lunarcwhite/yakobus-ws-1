<?php

use App\Models\MasterFeeBimbinganKhusus;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    config(['app.ws2_api_key' => 'rates-test-key', 'app.ws2_url' => 'https://ws2-test.test/api']);
    Cache::flush();
    Http::fake(['*' => Http::response(['data' => [['id' => 'unit-a', 'name' => 'Unit A']]])]);
    Schema::create('organization', function (Blueprint $table): void {
        $table->id();
        $table->string('nama_organization');
        $table->timestamps();
    });
    DB::table('organization')->insert([['id' => 1, 'nama_organization' => 'Unit A'], ['id' => 2, 'nama_organization' => 'Unit B']]);
    foreach (['master_fee_bina_prestasi_akademik' => 'bp_id', 'master_fee_bina_prestasi_non_akademik' => 'bpn_id', 'master_fee_pendalaman_materi' => 'pm_id'] as $table => $externalId) {
        Schema::create($table, function (Blueprint $blueprint) use ($externalId): void {
            $blueprint->id();
            $blueprint->unsignedBigInteger('id_organization')->nullable();
            $blueprint->string($externalId);
            $blueprint->string('unit_id');
            $blueprint->string('nama_kegiatan');
            $blueprint->decimal('fee_pertemuan', 18, 5);
            $blueprint->decimal('fee_alternate', 18, 5)->default(0);
            $blueprint->boolean('is_active')->default(true);
            $blueprint->timestamps();
        });
        DB::table($table)->insert([$externalId => 'activity-a', 'unit_id' => 'unit-a', 'id_organization' => 1,
            'nama_kegiatan' => 'Kegiatan A', 'fee_pertemuan' => 150000, 'fee_alternate' => 75000, 'is_active' => true]);
    }
    Schema::create('ekstrakurikulers', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->string('ekskur_api_id')->nullable();
        $table->string('nama_ekskul')->nullable();
        $table->decimal('fee_pertemuan', 18, 5)->nullable();
        $table->decimal('fee_alternate', 18, 5)->default(0);
        $table->timestamps();
    });
    DB::table('ekstrakurikulers')->insert(['id_organization' => 1, 'ekskur_api_id' => 'ex-a', 'nama_ekskul' => 'Ekskul A', 'fee_pertemuan' => 100000, 'fee_alternate' => 50000]);
    (require database_path('migrations/2026_11_10_000002_create_master_fee_bimbingan_khusus_table.php'))->up();
    DB::table('master_fee_bimbingan_khusus')->insert([
        ['id' => 1, 'id_organization' => 1, 'nama_kegiatan' => 'Bimbingan A', 'fee_pertemuan' => 200000, 'fee_alternate' => 80000, 'is_active' => true],
        ['id' => 2, 'id_organization' => 2, 'nama_kegiatan' => 'Bimbingan B', 'fee_pertemuan' => 300000, 'fee_alternate' => 0, 'is_active' => false],
    ]);
});

it('returns the existing fee and alternate fee for all four existing rates endpoints', function (string $url, array $expected, string $model) {
    $this->getJson($url)->assertUnauthorized();
    $this->getJson($url, ['X-API-Key' => 'rates-test-key'])->assertOk()->assertJsonPath('data.0.fee', $expected[0])
        ->assertJsonPath('data.0.fee_alternate', $expected[1]);
    $model::query()->firstOrFail()->update(['fee_alternate' => 42000]);
    $this->getJson($url, ['X-API-Key' => 'rates-test-key'])->assertJsonPath('data.0.fee_alternate', 42000);
})->with([
    ['/api/public/ekskur/rates?ekskul_id=ex-a', [100000, 50000], \App\Models\Ekstrakurikuler::class],
    ['/api/public/bina-prestasi-akademik/rates?bp_id=activity-a&unit_id=unit-a', [150000, 75000], \App\Models\MasterFeeBinaPrestasiAkademik::class],
    ['/api/public/bina-prestasi-non-akademik/rates?bpn_id=activity-a&unit_id=unit-a', [150000, 75000], \App\Models\MasterFeeBinaPrestasiNonAkademik::class],
    ['/api/public/pendalaman-materi/rates?pm_id=activity-a&unit_id=unit-a', [150000, 75000], \App\Models\MasterFeePendalamanMateri::class],
]);

it('authenticates, filters and returns current local bimbingan khusus rates', function () {
    $url = '/api/public/bimbingan-khusus/rates';
    $headers = ['X-API-Key' => 'rates-test-key'];
    $this->getJson($url)->assertUnauthorized();
    $this->getJson($url.'?id=1&id_organization=1', $headers)->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', 1)->assertJsonPath('data.0.id_organization', 1)
        ->assertJsonPath('data.0.unit', 'Unit A')->assertJsonPath('data.0.fee', 200000)
        ->assertJsonPath('data.0.fee_alternate', 80000)->assertJsonPath('data.0.is_active', true);
    $this->getJson($url.'?id=1&id_organization=2', $headers)->assertOk()->assertJsonCount(0, 'data');
    $this->getJson($url.'?id=invalid', $headers)->assertUnprocessable();
    MasterFeeBimbinganKhusus::withoutEvents(fn () => MasterFeeBimbinganKhusus::findOrFail(1)->update(['fee_alternate' => 90000]));
    $this->getJson($url.'?id=1', $headers)->assertJsonPath('data.0.fee_alternate', 90000);
    config(['app.ws2_api_key' => '']);
    $this->getJson($url)->assertUnauthorized();
});
