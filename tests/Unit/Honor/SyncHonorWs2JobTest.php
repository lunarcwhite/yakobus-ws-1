<?php

use App\Filament\Pages\Honor\ApprovalHonorKeuangan;
use App\Jobs\SyncHonorWs2Job;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    config([
        'app.ws2_url' => 'https://ws2-test.test/api',
        'app.ws2_api_key' => 'test-ws2-key',
    ]);

    Schema::dropIfExists('notifications');
    Schema::dropIfExists('users');
    Schema::dropIfExists('pengajuan_honors');
    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::dropIfExists('honor');
    Schema::dropIfExists('honor_bina_prestasi_akademik');
    Schema::dropIfExists('honor_bina_prestasi_non_akademik');
    Schema::dropIfExists('honor_pendalaman_materi');
    Schema::dropIfExists('honor_bimbingan_khusus');
    Schema::dropIfExists('master_fee_bimbingan_khusus');
    Schema::dropIfExists('master_fee_bina_prestasi_akademik');
    Schema::dropIfExists('master_fee_bina_prestasi_non_akademik');
    Schema::dropIfExists('master_fee_pendalaman_materi');
    Schema::dropIfExists('fee_transports');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('organization');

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

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::create('notifications', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->string('type');
        $table->morphs('notifiable');
        $table->text('data');
        $table->timestamp('read_at')->nullable();
        $table->timestamps();
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->string('kategori')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama');
        $table->string('unit')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('fee_transports', function (Blueprint $table) {
        $table->id();
        $table->decimal('jumlah', 15, 2)->default(60000);
        $table->timestamps();
    });

    Schema::create('honor', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('pelatih_id')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_ekskur')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->unsignedInteger('bulan')->nullable();
        $table->unsignedInteger('tahun')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->decimal('transport', 15, 2)->default(0);
        $table->string('api_approval_status')->nullable();
        $table->string('catatan_reject')->nullable();
        $table->unsignedBigInteger('monitoring_id')->nullable();
        $table->string('ekskur_id_in_ws2')->nullable();
        $table->string('jam_mulai', 10)->nullable();
        $table->string('jam_selesai', 10)->nullable();
        $table->timestamps();
    });

    Schema::create('honor_bina_prestasi_akademik', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('pelatih_id')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->unsignedInteger('bulan')->nullable();
        $table->unsignedInteger('tahun')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->decimal('transport', 15, 2)->default(0);
        $table->string('api_approval_status')->nullable();
        $table->string('catatan_reject')->nullable();
        $table->unsignedBigInteger('monitoring_id')->nullable();
        $table->string('bp_id_in_ws2')->nullable();
        $table->string('jam_mulai', 10)->nullable();
        $table->string('jam_selesai', 10)->nullable();
        $table->timestamps();
    });

    Schema::create('honor_bina_prestasi_non_akademik', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('pelatih_id')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->unsignedInteger('bulan')->nullable();
        $table->unsignedInteger('tahun')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->decimal('transport', 15, 2)->default(0);
        $table->string('api_approval_status')->nullable();
        $table->string('catatan_reject')->nullable();
        $table->unsignedBigInteger('monitoring_id')->nullable();
        $table->string('bpn_id_in_ws2')->nullable();
        $table->string('bpn_kelas_id')->nullable();
        $table->string('jam_mulai', 10)->nullable();
        $table->string('jam_selesai', 10)->nullable();
        $table->timestamps();
    });

    Schema::create('honor_pendalaman_materi', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('guru_id')->nullable();
        $table->string('nama_guru')->nullable();
        $table->string('mata_pelajaran')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->unsignedInteger('bulan')->nullable();
        $table->unsignedInteger('tahun')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->decimal('transport', 15, 2)->default(0);
        $table->string('api_approval_status')->nullable();
        $table->string('catatan_reject')->nullable();
        $table->unsignedBigInteger('monitoring_id')->nullable();
        $table->string('pm_id_in_ws2')->nullable();
        $table->string('jam_mulai', 10)->nullable();
        $table->string('jam_selesai', 10)->nullable();
        $table->timestamps();
    });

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
        $table->string('bulan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->string('jam_mulai', 10)->nullable();
        $table->string('jam_selesai', 10)->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function (Blueprint $table) {
        $table->id();
        $table->morphs('honorable');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee');
        $table->string('kegiatan');
        $table->string('unit')->nullable();
        $table->date('tanggal');
        $table->unsignedInteger('bulan');
        $table->unsignedInteger('tahun')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->decimal('transport', 15, 2)->default(0);
        $table->decimal('total', 15, 2)->default(0);
        $table->string('status_approval')->default('diapprove_kepala_unit');
        $table->string('source');
        $table->unsignedBigInteger('id_rekap_honor_per_orang')->nullable();
        $table->text('catatan_reject')->nullable();
        $table->timestamps();
    });

    Schema::create('rekap_honor_per_orangs', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('pelatih_id')->nullable();
        $table->string('nama_pegawai');
        $table->unsignedInteger('bulan');
        $table->unsignedInteger('tahun');
        $table->string('unit')->nullable();
        $table->decimal('total_fee', 15, 2)->default(0);
        $table->decimal('total_transport', 15, 2)->default(0);
        $table->decimal('total_keseluruhan', 15, 2)->default(0);
        $table->timestamps();
    });
});

test('SyncHonorWs2Job executes successfully, records cache status, and sends database notification', function () {
    $user = User::create([
        'name' => 'Finance Staff',
        'email' => 'finance@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    Http::fake([
        'https://ws2-test.test/api/laporan-kehadiran-pelatih' => Http::response(['status' => 'success', 'data' => []], 200),
        'https://ws2-test.test/api/laporan-kehadiran-pelatih-bp' => Http::response(['status' => 'success', 'data' => []], 200),
        'https://ws2-test.test/api/laporan-kehadiran-pelatih-bpn' => Http::response(['status' => 'success', 'data' => []], 200),
        'https://ws2-test.test/api/laporan-kehadiran-guru-pm' => Http::response(['status' => 'success', 'data' => []], 200),
        'https://ws2-test.test/api/laporan-kehadiran-guru-binsus' => Http::response(['status' => 'success', 'data' => []], 200),
    ]);

    $job = new SyncHonorWs2Job($user->id);
    $job->handle();

    $cacheKey = "ws2_sync_status_{$user->id}";
    $cached = Cache::get($cacheKey);

    expect($cached)->not->toBeNull()
        ->and($cached['status'])->toBe('completed')
        ->and($cached['counts']['ekskur'])->toBe(0)
        ->and($cached['counts']['akademik'])->toBe(0)
        ->and($cached['counts']['bpn'])->toBe(0)
        ->and($cached['counts']['pm'])->toBe(0);

    expect($user->notifications()->count())->toBe(1);
    $notif = $user->notifications()->first();
    expect($notif->data['title'])->toContain('Sinkronisasi Honor WS-2 Selesai');
});

test('SyncHonorWs2Job handles connection errors, records failed status in cache, and notifies user of failure', function () {
    $user = User::create([
        'name' => 'Finance Staff 2',
        'email' => 'finance2@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    Http::fake([
        'https://ws2-test.test/api/laporan-kehadiran-pelatih' => Http::response(['error' => 'Internal Server Error'], 500),
        'https://ws2-test.test/api/laporan-kehadiran-pelatih-bp' => Http::response(['status' => 'success', 'data' => []], 200),
        'https://ws2-test.test/api/laporan-kehadiran-pelatih-bpn' => Http::response(['status' => 'success', 'data' => []], 200),
        'https://ws2-test.test/api/laporan-kehadiran-guru-pm' => Http::response(['status' => 'success', 'data' => []], 200),
        'https://ws2-test.test/api/laporan-kehadiran-guru-binsus' => Http::response(['status' => 'success', 'data' => []], 200),
    ]);

    $job = new SyncHonorWs2Job($user->id);

    try {
        $job->handle();
        $this->fail('Harusnya melempar exception ketika endpoint mengembalikan 500.');
    } catch (\Throwable $e) {
        expect($e->getMessage())->toContain('API WS-2 (ekskur) mengembalikan status: 500');
    }

    $cacheKey = "ws2_sync_status_{$user->id}";
    $cached = Cache::get($cacheKey);

    expect($cached)->not->toBeNull()
        ->and($cached['status'])->toBe('failed')
        ->and($cached['error'])->toContain('500');

    expect($user->notifications()->count())->toBe(1);
    $notif = $user->notifications()->first();
    expect($notif->data['title'])->toContain('Sinkronisasi Honor WS-2 Gagal');
});

test('ApprovalHonorKeuangan startSyncHonorWs2 dispatches background job and checkSyncStatus resolves', function () {
    Queue::fake();

    $user = User::create([
        'name' => 'Finance Staff 3',
        'email' => 'finance3@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    $this->actingAs($user);

    $page = new ApprovalHonorKeuangan();
    expect($page->isSyncing)->toBeFalse();

    $page->startSyncHonorWs2();

    Queue::assertPushed(SyncHonorWs2Job::class, function ($job) use ($user) {
        return $job->userId === $user->id;
    });

    expect($page->isSyncing)->toBeTrue();

    // Simulasi selesai di background
    Cache::put("ws2_sync_status_{$user->id}", [
        'status' => 'completed',
        'counts' => [
            'ekskur' => 5,
            'akademik' => 3,
            'bpn' => 2,
            'pm' => 4,
        ],
    ], 600);

    $page->checkSyncStatus();

    expect($page->isSyncing)->toBeFalse()
        ->and(Cache::has("ws2_sync_status_{$user->id}"))->toBeFalse();
});

test('SyncHonorWs2Job defines WithoutOverlapping middleware to prevent concurrent execution', function () {
    $job = new SyncHonorWs2Job(1);
    $middleware = $job->middleware();

    expect($middleware)->toHaveCount(1)
        ->and($middleware[0])->toBeInstanceOf(\Illuminate\Queue\Middleware\WithoutOverlapping::class);
});

test('SyncHonorWs2Job throws descriptive exception if ngrok endpoint is offline', function () {
    $user = User::create([
        'name' => 'Finance Staff Ngrok',
        'email' => 'financer_ngrok@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    Http::fake([
        'https://ws2-test.test/api/laporan-kehadiran-pelatih' => Http::response(
            'The endpoint xyz.ngrok-free.app is offline. ERR_NGROK_3200',
            404
        ),
        'https://ws2-test.test/api/laporan-kehadiran-pelatih-bp' => Http::response(['status' => 'success', 'data' => []], 200),
        'https://ws2-test.test/api/laporan-kehadiran-pelatih-bpn' => Http::response(['status' => 'success', 'data' => []], 200),
        'https://ws2-test.test/api/laporan-kehadiran-guru-pm' => Http::response(['status' => 'success', 'data' => []], 200),
        'https://ws2-test.test/api/laporan-kehadiran-guru-binsus' => Http::response(['status' => 'success', 'data' => []], 200),
    ]);

    $job = new SyncHonorWs2Job($user->id);

    try {
        $job->handle();
        $this->fail('Harusnya melempar exception saat ngrok offline.');
    } catch (\Throwable $e) {
        expect($e->getMessage())->toContain('Endpoint tunnel ngrok sedang offline');
    }
});


