<?php

namespace Tests\Unit\Event;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\EditTanggalPelaksanaanKegiatan;
use App\Models\Employee;
use App\Models\QuartalDate;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Services\CreateUserForEmployee;
use App\Services\SyncLinimasa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

class TestableEditTanggalPelaksanaanKegiatan extends EditTanggalPelaksanaanKegiatan
{
    public function __construct(TanggalPelaksanaanKegiatan $record)
    {
        $this->record = $record;
        $this->originalQuartalId = null;
        $this->originalQuartalName = null;
    }

    public function triggerAfterSave(): void
    {
        $this->afterSave();
    }
}

beforeEach(function () {
    Model::unguard();
    \App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables\TanggalPelaksanaanKegiatansTable::clearQuartalsCache();

    if (DB::connection()->getDriverName() === 'sqlite') {
        DB::connection()->getPdo()->sqliteCreateFunction('FIELD', function (...$args) {
            $value = array_shift($args);
            $pos = array_search($value, $args);
            return $pos === false ? 0 : $pos + 1;
        });
    }

    Schema::dropIfExists('anggaran_program_kerja');
    Schema::dropIfExists('output_outcome');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('aktivitas_kunci');
    Schema::dropIfExists('fase_program_kerja');
    Schema::dropIfExists('fase_aktifitas');
    Schema::dropIfExists('quartal_dates');
    Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::dropIfExists('sasaran_peserta_program_kerja');
    Schema::dropIfExists('sasaran_peserta_event_frekuensis');
    Schema::dropIfExists('kegiatan_output_kuncis');
    Schema::dropIfExists('linimasa_program_kerjas');
    Schema::dropIfExists('employee');

    Schema::create('anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->string('input_phase')->nullable();
        $table->double('total_budget_line')->default(0);
        $table->timestamps();
    });

    Schema::create('quartal_dates', function (Blueprint $table) {
        $table->id();
        $table->string('nama_quartal')->nullable();
        $table->string('nama')->nullable();
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->string('outcome')->nullable();
        $table->string('kode_outcome')->nullable();
        $table->timestamps();
    });

    Schema::create('output_outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_outcome')->nullable();
        $table->string('output_outcome')->nullable();
        $table->string('target')->nullable();
        $table->string('keterangan')->nullable();
        $table->timestamps();
    });

    Schema::create('aktivitas_kunci', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_fase_program_kerja')->nullable();
        $table->string('aktivitas_kunci')->nullable();
        $table->string('output_kunci')->nullable();
        $table->timestamps();
    });

    Schema::create('fase_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_fase_aktifitas')->nullable();
        $table->timestamps();
    });

    Schema::create('fase_aktifitas', function (Blueprint $table) {
        $table->id();
        $table->string('fase')->nullable();
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama')->nullable();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->date('tanggal_mulai_kegiatan')->nullable();
        $table->date('tanggal_selesai_kegiatan')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->integer('frekuensi')->default(0);
        $table->boolean('pelaksanaan_termasuk_hari_weekend')->default(false);
        $table->string('lokasi_kegiatan')->nullable();
        $table->integer('is_active')->default(1);
        $table->boolean('is_event_tambahan')->default(false);
        $table->timestamps();
    });

    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('lokasi_kegiatan')->nullable();
        $table->timestamps();
    });

    Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->unsignedBigInteger('id_satuan_peserta')->nullable();
        $table->integer('jumlah_peserta')->nullable();
        $table->timestamps();
    });

    Schema::create('sasaran_peserta_event_frekuensis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event_frekuensi')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->unsignedBigInteger('id_satuan_peserta')->nullable();
        $table->integer('jumlah_peserta')->nullable();
        $table->timestamps();
    });

    Schema::create('kegiatan_output_kuncis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->unsignedBigInteger('id_output_outcome')->nullable();
        $table->timestamps();
    });

    Schema::create('linimasa_program_kerjas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('kegiatan')->nullable();
        $table->string('output')->nullable();
        $table->string('slug')->nullable();
        $table->string('input_phase')->nullable();
        $table->date('rencana_mulai')->nullable();
        $table->date('rencana_selesai')->nullable();
        $table->date('aktual_selesai')->nullable();
        $table->integer('status')->default(0);
        $table->timestamps();
    });

    QuartalDate::create([
        'nama_quartal' => 'Q4',
        'nama' => 'Q4',
        'tanggal_mulai' => '2026-10-01',
        'tanggal_selesai' => '2026-12-31',
    ]);
});

afterEach(function () {
    \App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables\TanggalPelaksanaanKegiatansTable::clearQuartalsCache();
});

test('EditTanggalPelaksanaanKegiatan afterSave synchronizes id_employee to existing frekuensi records when PIC is updated', function () {
    // Mock CreateUserForEmployee to prevent user creation logic during testing
    $mockCreateUser = \Mockery::mock(CreateUserForEmployee::class);
    $mockCreateUser->shouldReceive('execute')->andReturnNull();
    app()->instance(CreateUserForEmployee::class, $mockCreateUser);

    $oldEmployeeId = 88;
    $newEmployeeId = 314;

    // Create event with new PIC (e.g. Monica)
    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Parents Consultation Day',
        'id_employee' => $newEmployeeId,
        'tanggal_mulai_kegiatan' => '2026-11-21',
        'tanggal_selesai_kegiatan' => '2026-11-21',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
    ]);

    // Create frekuensi with old PIC (e.g. Indriani #88) and another with null PIC
    $freqOld = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-11-21',
        'tanggal_selesai' => '2026-11-21',
        'id_employee' => $oldEmployeeId,
    ]);

    $freqNull = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-11-22',
        'tanggal_selesai' => '2026-11-22',
        'id_employee' => null,
    ]);

    $freqAlreadyNew = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-11-23',
        'tanggal_selesai' => '2026-11-23',
        'id_employee' => $newEmployeeId,
    ]);

    // Run afterSave
    $page = new TestableEditTanggalPelaksanaanKegiatan($event);
    $page->triggerAfterSave();

    // Verify all frekuensi records now have the new employee ID
    expect($freqOld->fresh()->id_employee)->toBe($newEmployeeId)
        ->and($freqNull->fresh()->id_employee)->toBe($newEmployeeId)
        ->and($freqAlreadyNew->fresh()->id_employee)->toBe($newEmployeeId);
});

test('SyncLinimasa synchronizes id_employee to existing frekuensi when makePicEvent is true', function () {
    $mockCreateUser = \Mockery::mock(CreateUserForEmployee::class);
    $mockCreateUser->shouldReceive('execute')->andReturnNull();
    app()->instance(CreateUserForEmployee::class, $mockCreateUser);

    $oldEmployeeId = 88;
    $newEmployeeId = 314;

    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Test Sync Linimasa Event',
        'id_employee' => $oldEmployeeId,
        'tanggal_mulai_kegiatan' => '2026-11-21',
        'tanggal_selesai_kegiatan' => '2026-11-21',
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-11-21',
        'tanggal_selesai' => '2026-11-21',
        'id_employee' => $oldEmployeeId,
    ]);

    $service = new SyncLinimasa();
    $service->execute($event, $newEmployeeId, makePicEvent: true);

    expect($event->fresh()->id_employee)->toBe($newEmployeeId)
        ->and($freq->fresh()->id_employee)->toBe($newEmployeeId);
});
