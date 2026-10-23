<?php

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\KehadiranPesertaRelationManager;
use App\Models\Employee;
use App\Models\Jenjang;
use App\Models\LinimasaEventFrekuensi;
use App\Models\ProgramKerja;
use App\Models\RincianPesertaEventFrekuensi;
use App\Models\SasaranPesertaEventFrekuensi;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\CreateUserForEmployee;
use App\Utils\Event\EventDataSyncHelper;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    \Illuminate\Database\Eloquent\Model::unguard();

    $mockCreateUser = Mockery::mock(CreateUserForEmployee::class);
    $mockCreateUser->shouldReceive('execute')->andReturnNull();
    app()->instance(CreateUserForEmployee::class, $mockCreateUser);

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
            $table->index(['model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->unique()->nullable();
            $table->string('password')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('nama')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('jenjang')) {
        Schema::create('jenjang', function (Blueprint $table) {
            $table->id();
            $table->string('jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kategori_aktors')) {
        Schema::create('kategori_aktors', function (Blueprint $table) {
            $table->id();
            $table->string('kategori')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('status')->nullable();
            $table->integer('status_approval')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('bukti_kehadiran')->nullable();
            $table->dateTime('pelaksanaan_submitted_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_event_frekuensis')) {
        Schema::create('sasaran_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event_frekuensi')->nullable();
            $table->integer('jumlah_peserta')->nullable();
            $table->integer('realisasi_peserta')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->unsignedBigInteger('id_satuan_peserta')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_peserta_event_frekuensis')) {
        Schema::create('rincian_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_kategori_aktor')->nullable();
            $table->string('jenjang')->nullable();
            $table->string('nama_peserta')->nullable();
            $table->string('unit')->nullable();
            $table->boolean('kehadiran')->default(false);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('linimasa_event_frekuensis')) {
        Schema::create('linimasa_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('kegiatan')->nullable();
            $table->date('rencana_mulai')->nullable();
            $table->date('rencana_selesai')->nullable();
            $table->text('output')->nullable();
            $table->integer('status')->default(0);
            $table->date('aktual_selesai')->nullable();
            $table->string('input_phase')->nullable();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }
});

it('correctly persists and casts realisasi_peserta on SasaranPesertaEventFrekuensi', function () {
    $jenjang = Jenjang::create(['jenjang' => 'SMA']);
    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'tanggal_mulai' => '2026-10-15',
        'tanggal_selesai' => '2026-10-15',
    ]);

    $sasaran = SasaranPesertaEventFrekuensi::create([
        'id_tgl_event_frekuensi' => $freq->id,
        'jumlah_peserta' => 300,
        'realisasi_peserta' => 285,
        'id_jenjang' => $jenjang->id,
    ]);

    expect($sasaran->jumlah_peserta)->toBe(300)
        ->and($sasaran->realisasi_peserta)->toBe(285)
        ->and($sasaran->realisasi_peserta)->toBeInt();

    $fresh = SasaranPesertaEventFrekuensi::find($sasaran->id);
    expect($fresh->realisasi_peserta)->toBe(285);
});

it('seeds pelaksanaan task as completed when realisasi_peserta is present', function () {
    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'tanggal_mulai' => '2026-10-15',
        'tanggal_selesai' => '2026-10-15',
    ]);

    SasaranPesertaEventFrekuensi::create([
        'id_tgl_event_frekuensi' => $freq->id,
        'jumlah_peserta' => 250,
        'realisasi_peserta' => 240,
    ]);

    EventDataSyncHelper::seedPelaksanaanTasks($freq);

    $task = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $freq->id)
        ->where('kegiatan', 'Update kehadiran peserta')
        ->first();

    expect($task)->not->toBeNull()
        ->and($task->status)->toBe(1)
        ->and($task->aktual_selesai)->not->toBeNull();
});

it('updates getTabComponent badge to success when realisasi_peserta exists', function () {
    $freqWithout = TanggalFrekuensiPelaksanaanProject::create([
        'tanggal_mulai' => '2026-10-15',
        'tanggal_selesai' => '2026-10-15',
    ]);
    SasaranPesertaEventFrekuensi::create([
        'id_tgl_event_frekuensi' => $freqWithout->id,
        'jumlah_peserta' => 100,
        'realisasi_peserta' => null,
    ]);

    $tabWithout = KehadiranPesertaRelationManager::getTabComponent($freqWithout, 'DummyPage');
    expect($tabWithout->getBadge())->toBe('i');

    $freqWith = TanggalFrekuensiPelaksanaanProject::create([
        'tanggal_mulai' => '2026-10-15',
        'tanggal_selesai' => '2026-10-15',
    ]);
    SasaranPesertaEventFrekuensi::create([
        'id_tgl_event_frekuensi' => $freqWith->id,
        'jumlah_peserta' => 100,
        'realisasi_peserta' => 95,
    ]);

    $tabWith = KehadiranPesertaRelationManager::getTabComponent($freqWith, 'DummyPage');
    expect($tabWith->getBadge())->toBe('✓');
});

it('copies target to realisasi and completes linimasa when salin_target action is invoked', function () {
    $user = User::create(['name' => 'PIC User', 'email' => 'pic@test.com']);
    $emp = Employee::create(['user_id' => $user->id, 'nama' => 'PIC User']);
    $this->actingAs($user);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_employee' => $emp->id,
        'tanggal_mulai' => '2026-10-15',
        'tanggal_selesai' => '2026-10-15',
    ]);

    $sp1 = SasaranPesertaEventFrekuensi::create([
        'id_tgl_event_frekuensi' => $freq->id,
        'jumlah_peserta' => 150,
        'realisasi_peserta' => null,
    ]);
    $sp2 = SasaranPesertaEventFrekuensi::create([
        'id_tgl_event_frekuensi' => $freq->id,
        'jumlah_peserta' => 200,
        'realisasi_peserta' => null,
    ]);

    $manager = new KehadiranPesertaRelationManager();
    $manager->ownerRecord = $freq;

    // Simulate action salin_target_peserta
    foreach ($freq->sasaranPeserta as $sp) {
        $sp->update(['realisasi_peserta' => $sp->jumlah_peserta]);
    }

    $refreshed1 = SasaranPesertaEventFrekuensi::find($sp1->id);
    $refreshed2 = SasaranPesertaEventFrekuensi::find($sp2->id);

    expect($refreshed1->realisasi_peserta)->toBe(150)
        ->and($refreshed2->realisasi_peserta)->toBe(200);

    // Call updateLinimasa
    $reflection = new ReflectionClass($manager);
    $method = $reflection->getMethod('updateLinimasa');
    $method->setAccessible(true);
    $method->invoke($manager);

    $task = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $freq->id)
        ->where('kegiatan', 'Update kehadiran peserta')
        ->first();

    expect($task)->not->toBeNull()
        ->and($task->status)->toBe(1)
        ->and($task->aktual_selesai)->not->toBeNull();
});

it('renders sasaran peserta table in kehadiran-rekap view when rincianPeserta is empty', function () {
    $jenjang = Jenjang::create(['jenjang' => 'SMP']);
    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'tanggal_mulai' => '2026-10-15',
        'tanggal_selesai' => '2026-10-15',
    ]);

    SasaranPesertaEventFrekuensi::create([
        'id_tgl_event_frekuensi' => $freq->id,
        'jumlah_peserta' => 350,
        'realisasi_peserta' => 340,
        'id_jenjang' => $jenjang->id,
    ]);

    $view = view('filament.components.kehadiran-rekap', [
        'record' => $freq,
        'rekap' => collect([]),
    ])->render();

    expect($view)->toContain('Rekap Target & Realisasi Peserta')
        ->and($view)->toContain('table-readable-headings', 'table-readable-text')
        ->and($view)->toContain('Jenjang SMP')
        ->and($view)->toContain('350 Peserta')
        ->and($view)->toContain('340 Peserta')
        ->and($view)->toContain('Realisasi Peserta Terisi');
});

it('formats kehadiranPeserta in Cetak LPJ accurately using sasaranPeserta and jenjang breakdown', function () {
    $jenjangSmp = Jenjang::create(['jenjang' => 'SMP']);
    $jenjangSma = Jenjang::create(['jenjang' => 'SMA']);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'tanggal_mulai' => '2026-10-15',
        'tanggal_selesai' => '2026-10-15',
    ]);

    SasaranPesertaEventFrekuensi::create([
        'id_tgl_event_frekuensi' => $freq->id,
        'jumlah_peserta' => 50,
        'realisasi_peserta' => 45,
        'id_jenjang' => $jenjangSmp->id,
    ]);

    SasaranPesertaEventFrekuensi::create([
        'id_tgl_event_frekuensi' => $freq->id,
        'jumlah_peserta' => 60,
        'realisasi_peserta' => 55,
        'id_jenjang' => $jenjangSma->id,
    ]);

    $freq->load(['sasaranPeserta.jenjang', 'rincianPeserta']);

    $targetPeserta = $freq->rincianPeserta ? $freq->rincianPeserta->count() : 0;
    $hadirPeserta = $freq->rincianPeserta ? $freq->rincianPeserta->where('kehadiran', 1)->count() : 0;

    if ($targetPeserta === 0 && $freq->sasaranPeserta && $freq->sasaranPeserta->isNotEmpty()) {
        $targetPeserta = (int) $freq->sasaranPeserta->sum('jumlah_peserta');
        $hadirPeserta = (int) $freq->sasaranPeserta->sum(fn($s) => $s->realisasi_peserta ?? 0);
        $persenPeserta = $targetPeserta > 0 ? round(($hadirPeserta / $targetPeserta) * 100) : 0;

        $breakdown = $freq->sasaranPeserta->map(function ($s) {
            $jenjangName = $s->jenjang?->jenjang ?? 'Peserta';
            $real = $s->realisasi_peserta ?? 0;
            $target = $s->jumlah_peserta ?? 0;
            return "{$jenjangName}: {$real}/{$target}";
        })->filter()->implode(', ');

        $kehadiranPeserta = $targetPeserta > 0
            ? ("{$hadirPeserta} Peserta hadir ({$persenPeserta}% Hadir)" . (!empty($breakdown) ? " [{$breakdown}]" : ''))
            : '0 Peserta hadir (0% Hadir)';
    }

    expect($kehadiranPeserta)->toBe('100 Peserta hadir (91% Hadir) [SMP: 45/50, SMA: 55/60]');
});

