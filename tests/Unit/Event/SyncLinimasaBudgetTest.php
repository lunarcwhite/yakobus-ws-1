<?php

use App\Models\AnggaranProgramKerja;
use App\Models\LinimasaProgramKerja;
use App\Models\ProgramKerja;
use App\Models\QuartalDate;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\UpdateAnggaranProgramKerja;
use App\Services\CreateUserForEmployee;
use App\Services\SyncLinimasa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    if (DB::connection()->getDriverName() === 'sqlite') {
        DB::connection()->getPdo()->sqliteCreateFunction('FIELD', function (...$args) {
            $value = array_shift($args);
            $pos = array_search($value, $args);
            return $pos === false ? 0 : $pos + 1;
        });
    }

    // Mock CreateUserForEmployee so tests focus on SyncLinimasa logic without role/user dependencies
    $mockCreateUser = Mockery::mock(CreateUserForEmployee::class);
    $mockCreateUser->shouldReceive('execute')->andReturnNull();
    app()->instance(CreateUserForEmployee::class, $mockCreateUser);

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->string('nama_organization_full')->nullable();
            $table->string('kategori')->nullable();
            $table->decimal('anggaran_organization', 15, 2)->default(0);
            $table->decimal('anggaran_awal', 15, 2)->nullable();
            $table->integer('jumlah_siswa')->nullable();
            $table->decimal('anggaran_per_siswa', 15, 2)->nullable();
            $table->decimal('anggaran_event_peserta_didik', 15, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->string('status')->nullable();
            $table->integer('status_approval')->default(0);
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('quartal_dates')) {
        Schema::create('quartal_dates', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('linimasa_program_kerjas')) {
        Schema::create('linimasa_program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->string('kegiatan');
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
            $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->dateTime('rencana_mulai')->nullable();
            $table->dateTime('rencana_selesai')->nullable();
            $table->dateTime('aktual_selesai')->nullable();
            $table->string('output')->nullable();
            $table->string('slug')->nullable();
            $table->integer('status')->default(0);
            $table->string('input_phase')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->string('keterangan')->nullable();
            $table->double('q1_kuantitas')->default(1);
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->double('q2_frekuensi')->default(1);
            $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
            $table->double('q3_volume')->default(1);
            $table->unsignedBigInteger('id_satuan_volume')->nullable();
            $table->double('harga_satuan')->default(0);
            $table->double('total_budget_line')->default(0);
            $table->string('input_phase')->default('Desain');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('update_anggaran_program_kerja')) {
        Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->string('keterangan')->nullable();
            $table->double('q1_kuantitas')->default(1);
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->double('q2_frekuensi')->default(1);
            $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
            $table->double('q3_volume')->default(1);
            $table->unsignedBigInteger('id_satuan_volume')->nullable();
            $table->double('harga_satuan')->default(0);
            $table->double('total_budget_line')->default(0);
            $table->string('input_phase')->default('Desain');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('output_outcome')) {
        Schema::create('output_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kegiatan_output_kunci')) {
        Schema::create('kegiatan_output_kunci', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_output_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktivitas_kunci')) {
        Schema::create('aktivitas_kunci', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_fase_program_kerja')->nullable();
            $table->string('aktivitas_kunci')->nullable();
            $table->string('output_kunci')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('fase_program_kerja')) {
        Schema::create('fase_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_fase_aktifitas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('fase_aktifitas')) {
        Schema::create('fase_aktifitas', function (Blueprint $table) {
            $table->id();
            $table->string('fase')->nullable();
            $table->timestamps();
        });
    }

    QuartalDate::create([
        'nama' => 'Q1',
        'tanggal_mulai' => '2026-01-01',
        'tanggal_selesai' => '2026-03-31',
    ]);
});

test('SyncLinimasa automatically copies design budget to update_anggaran_program_kerja and completes sync linimasa task', function () {
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker Test']);
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event dengan Budget',
        'tanggal_mulai_kegiatan' => '2026-02-01',
        'tanggal_selesai_kegiatan' => '2026-02-05',
    ]);

    // Buat budget di fase Desain
    $anggaran1 = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => 10,
        'id_sumber_dana' => 1,
        'keterangan' => 'Konsumsi Peserta',
        'q1_kuantitas' => 50,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 25000,
        'total_budget_line' => 1250000,
    ]);

    $anggaran2 = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => 11,
        'id_sumber_dana' => 1,
        'keterangan' => 'Honor Pembicara',
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 500000,
        'total_budget_line' => 500000,
    ]);

    // Jalankan service SyncLinimasa (simulasi aksi "Tarik data linimasa event")
    $syncService = app(SyncLinimasa::class);
    $result = $syncService->execute($event, employeeId: 99);

    expect($result)->toBeTrue();

    // 1. Verifikasi tabel update_anggaran_program_kerja terisi dengan tepat
    $backups = UpdateAnggaranProgramKerja::where('id_tgl_event', $event->id)->get();
    expect($backups)->toHaveCount(2);

    $backup1 = $backups->firstWhere('id_anggaran_program_kerja', $anggaran1->id);
    expect($backup1)->not->toBeNull()
        ->and($backup1->id_item_anggaran)->toBe(10)
        ->and((float) $backup1->q1_kuantitas)->toBe(50.0)
        ->and((float) $backup1->harga_satuan)->toBe(25000.0)
        ->and((float) $backup1->total_budget_line)->toBe(1250000.0);

    $backup2 = $backups->firstWhere('id_anggaran_program_kerja', $anggaran2->id);
    expect($backup2)->not->toBeNull()
        ->and($backup2->id_item_anggaran)->toBe(11)
        ->and((float) $backup2->q1_kuantitas)->toBe(1.0)
        ->and((float) $backup2->harga_satuan)->toBe(500000.0)
        ->and((float) $backup2->total_budget_line)->toBe(500000.0);

    // 2. Verifikasi task linimasa 'Sinkronisasi budget event' berstatus selesai
    $linimasaBudget = LinimasaProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $event->id)
        ->where('kegiatan', 'Sinkronisasi budget event')
        ->first();

    expect($linimasaBudget)->not->toBeNull()
        ->and($linimasaBudget->status)->toBe(1)
        ->and($linimasaBudget->aktual_selesai)->not->toBeNull();
});

test('SyncLinimasa is idempotent and does not overwrite existing snapshot on subsequent executions', function () {
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker Idempotent']);
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Idempotent',
        'tanggal_mulai_kegiatan' => '2026-02-01',
        'tanggal_selesai_kegiatan' => '2026-02-05',
    ]);

    $anggaran = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => 20,
        'q1_kuantitas' => 10,
        'harga_satuan' => 10000,
        'total_budget_line' => 100000,
    ]);

    $syncService = app(SyncLinimasa::class);

    // Eksekusi pertama: snapshot dibuat
    $syncService->execute($event, employeeId: 99);

    expect(UpdateAnggaranProgramKerja::where('id_tgl_event', $event->id)->count())->toBe(1);

    // Simulasikan user mengubah kuantitas di fase perencanaan menjadi 25
    $anggaran->update([
        'q1_kuantitas' => 25,
        'total_budget_line' => 250000,
    ]);

    // Eksekusi kedua (misal user klik pulihkan/tarik ulang data linimasa)
    $syncService->execute($event, employeeId: 99);

    // Snapshot Desain harus tetap 1 record dan kuantitas aslinya (10) tidak tertimpa perubahan perencanaan
    $backup = UpdateAnggaranProgramKerja::where('id_tgl_event', $event->id)->first();
    expect(UpdateAnggaranProgramKerja::where('id_tgl_event', $event->id)->count())->toBe(1)
        ->and((float) $backup->q1_kuantitas)->toBe(10.0)
        ->and((float) $backup->total_budget_line)->toBe(100000.0);
});

test('SyncLinimasa on event without budget marks linimasa task as completed without creating backup records', function () {
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker Tanpa Budget']);
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event 0 Budget',
        'tanggal_mulai_kegiatan' => '2026-02-01',
        'tanggal_selesai_kegiatan' => '2026-02-05',
    ]);

    $syncService = app(SyncLinimasa::class);
    $result = $syncService->execute($event, employeeId: 99);

    expect($result)->toBeTrue();
    expect(UpdateAnggaranProgramKerja::where('id_tgl_event', $event->id)->count())->toBe(0);

    $linimasaBudget = LinimasaProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $event->id)
        ->where('kegiatan', 'Sinkronisasi budget event')
        ->first();

    expect($linimasaBudget)->not->toBeNull()
        ->and($linimasaBudget->status)->toBe(1)
        ->and($linimasaBudget->aktual_selesai)->not->toBeNull();
});

test('SyncLinimasa ignores Planning budget items and does not create update_anggaran_program_kerja for event with only Planning budget', function () {
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker Planning Only']);
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Added in Planning',
        'tanggal_mulai_kegiatan' => '2026-02-01',
        'tanggal_selesai_kegiatan' => '2026-02-05',
    ]);

    // Budget ditambahkan saat fase Planning
    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => 50,
        'q1_kuantitas' => 5,
        'harga_satuan' => 200000,
        'total_budget_line' => 1000000,
        'input_phase' => 'Planning',
    ]);

    $syncService = app(SyncLinimasa::class);
    $result = $syncService->execute($event, employeeId: 99);

    expect($result)->toBeTrue();
    // Tidak boleh ada snapshot di update_anggaran_program_kerja karena event di Desain adalah 0 budget
    expect(UpdateAnggaranProgramKerja::where('id_tgl_event', $event->id)->count())->toBe(0);

    $linimasaBudget = LinimasaProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $event->id)
        ->where('kegiatan', 'Sinkronisasi budget event')
        ->first();

    expect($linimasaBudget)->not->toBeNull()
        ->and($linimasaBudget->status)->toBe(1)
        ->and($linimasaBudget->aktual_selesai)->not->toBeNull();
});

