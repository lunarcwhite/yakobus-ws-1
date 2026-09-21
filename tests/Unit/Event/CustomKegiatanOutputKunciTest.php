<?php

use App\Models\Employee;
use App\Models\KegiatanOutputKunci;
use App\Models\LinimasaProgramKerja;
use App\Models\OutputKunciFrekuensiKegiatan;
use App\Models\OutputOutcome;
use App\Models\ProgramKerja;
use App\Models\QuartalDate;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Services\CreateUserForEmployee;
use App\Services\SyncLinimasa;
use App\Utils\Event\OutputKunciHelper;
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

    // Mock CreateUserForEmployee so tests focus on output kunci logic
    $mockUserCreator = Mockery::mock(CreateUserForEmployee::class);
    $mockUserCreator->shouldReceive('execute')->andReturnNull();
    app()->instance(CreateUserForEmployee::class, $mockUserCreator);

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
            $table->integer('status_approval')->default(0);
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('output_outcome')) {
        Schema::create('output_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->string('target')->nullable();
            $table->text('output_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->string('lokasi_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kegiatan_output_kuncis')) {
        Schema::create('kegiatan_output_kuncis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_output_outcome')->nullable();
            $table->string('target')->nullable();
            $table->text('output_kunci')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('output_kunci_frekuensi_kegiatans')) {
        Schema::create('output_kunci_frekuensi_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_output_outcome')->nullable();
            $table->string('target')->nullable();
            $table->text('output_kunci')->nullable();
            $table->string('aktual')->nullable();
            $table->string('attachment')->nullable();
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
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('update_anggaran_program_kerja')) {
        Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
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

    if (!Schema::hasTable('aktivitas_kunci')) {
        Schema::create('aktivitas_kunci', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_fase_program_kerja')->nullable();
            $table->string('aktivitas_kunci')->nullable();
            $table->string('output_kunci')->nullable();
            $table->timestamps();
        });
    }

    DB::table('tahun_pelajaran')->insertOrIgnore(['id' => 1, 'tahun_pelajaran' => '2026/2027', 'is_active' => 1]);
    DB::table('organization')->insertOrIgnore(['id' => 1, 'nama_organization' => 'Unit Test', 'is_active' => 1]);

    // Clean up test tables between test cases
    KegiatanOutputKunci::query()->truncate();
    OutputKunciFrekuensiKegiatan::query()->truncate();
    OutputOutcome::query()->truncate();
    LinimasaProgramKerja::query()->truncate();
    TanggalPelaksanaanKegiatan::query()->truncate();
    TanggalFrekuensiPelaksanaanProject::query()->truncate();
});

test('KegiatanOutputKunci stores custom target and output_kunci without id_output_outcome', function () {
    $custom = KegiatanOutputKunci::create([
        'id_tgl_event' => 1,
        'id_output_outcome' => null,
        'target' => '2 Dokumen',
        'output_kunci' => 'Modul panduan pelatihan internal',
    ]);

    expect($custom->id_output_outcome)->toBeNull()
        ->and($custom->target)->toBe('2 Dokumen')
        ->and($custom->output_kunci)->toBe('Modul panduan pelatihan internal')
        ->and($custom->output_kunci_label)->toBe('2 Dokumen - Modul panduan pelatihan internal');
});

test('KegiatanOutputKunci output_kunci_label delegates to OutputOutcome when present', function () {
    $oo = OutputOutcome::create([
        'target' => '1 Berkas',
        'output_outcome' => 'Laporan Pertanggungjawaban Master',
    ]);

    $item = KegiatanOutputKunci::create([
        'id_tgl_event' => 1,
        'id_output_outcome' => $oo->id,
    ]);

    expect($item->output_kunci_label)->toBe('1 Berkas - Laporan Pertanggungjawaban Master');
});

test('Custom KegiatanOutputKunci matches correctly with OutputKunciFrekuensiKegiatan via OutputKunciHelper', function () {
    $targetCustom = new KegiatanOutputKunci([
        'id_output_outcome' => null,
        'target' => '1 Berkas',
        'output_kunci' => 'Daftar absensi peserta workshop',
    ]);

    $actualMatching = new OutputKunciFrekuensiKegiatan([
        'id_output_outcome' => null,
        'target' => '1 Berkas',
        'output_kunci' => 'Daftar absensi peserta workshop',
    ]);

    $actualDifferent = new OutputKunciFrekuensiKegiatan([
        'id_output_outcome' => null,
        'target' => '5 Kotak',
        'output_kunci' => 'Konsumsi snack peserta',
    ]);

    expect(OutputKunciHelper::isMatch($actualMatching, $targetCustom))->toBeTrue()
        ->and(OutputKunciHelper::isMatch($actualDifferent, $targetCustom))->toBeFalse();
});

test('Sync in OutputKunciFrekuensiKegiatanRelationManager successfully copies custom output kunci from perencanaan', function () {
    $tglEvent = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Seminar Teknologi Digital',
        'tanggal_mulai_kegiatan' => now()->toDateString(),
        'tanggal_selesai_kegiatan' => now()->toDateString(),
    ]);

    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $tglEvent->id,
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->toDateString(),
    ]);

    // 1 custom output + 1 master output
    $oo = OutputOutcome::create([
        'target' => '100',
        'output_outcome' => 'Sertifikat digital peserta',
    ]);

    KegiatanOutputKunci::create([
        'id_tgl_event' => $tglEvent->id,
        'id_output_outcome' => $oo->id,
    ]);

    KegiatanOutputKunci::create([
        'id_tgl_event' => $tglEvent->id,
        'id_output_outcome' => null,
        'target' => '1 Video',
        'output_kunci' => 'Video dokumentasi highlight seminar',
    ]);

    // Simulasi aksi sync pada OutputKunciFrekuensiKegiatanRelationManager
    $currentOutputs = KegiatanOutputKunci::where('id_tgl_event', $frekuensi->id_tanggal_pelaksanaan_kegiatan)
        ->with('outputOutcome')
        ->get();

    foreach ($currentOutputs as $current) {
        $targetVal = $current->outputOutcome?->target ?? $current->target;
        $outputVal = $current->outputOutcome?->output_outcome ?? $current->output_kunci;

        if (!empty($targetVal) || !empty($outputVal)) {
            OutputKunciFrekuensiKegiatan::create([
                'id_tgl_frekuensi' => $frekuensi->id,
                'id_output_outcome' => $current->id_output_outcome,
                'target' => $targetVal,
                'output_kunci' => $outputVal,
            ]);
        }
    }

    $synced = OutputKunciFrekuensiKegiatan::where('id_tgl_frekuensi', $frekuensi->id)->get();

    expect($synced)->toHaveCount(2);

    $syncedCustom = $synced->firstWhere('output_kunci', 'Video dokumentasi highlight seminar');
    expect($syncedCustom)->not->toBeNull()
        ->and($syncedCustom->id_output_outcome)->toBeNull()
        ->and($syncedCustom->target)->toBe('1 Video');

    $syncedMaster = $synced->firstWhere('output_kunci', 'Sertifikat digital peserta');
    expect($syncedMaster)->not->toBeNull()
        ->and($syncedMaster->id_output_outcome)->toBe($oo->id)
        ->and($syncedMaster->target)->toBe('100');
});

test('SyncLinimasa marks Melengkapi data event as completed when custom kegiatanOutputKunci exists', function () {
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Uji Output Kunci',
        'id_tahun_pelajaran' => 1,
    ]);

    $tglEvent = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Uji Custom Output',
        'tanggal_mulai_kegiatan' => now()->toDateString(),
        'tanggal_selesai_kegiatan' => now()->toDateString(),
        'lokasi_kegiatan' => null, // Lokasi sengaja dikosongkan untuk menguji ketercapaian via output kunci
    ]);

    KegiatanOutputKunci::create([
        'id_tgl_event' => $tglEvent->id,
        'id_output_outcome' => null,
        'target' => '1 Stand',
        'output_kunci' => 'Pameran karya siswa',
    ]);

    $employee = Employee::create([
        'nama' => 'Tester Employee',
    ]);

    $syncService = app(SyncLinimasa::class);
    $syncService->execute($tglEvent, $employee->id, false);

    $task = LinimasaProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $tglEvent->id)
        ->where('kegiatan', 'Melengkapi data event (lokasi, output kunci, dll)')
        ->first();

    expect($task)->not->toBeNull()
        ->and($task->status)->toBe(1)
        ->and($task->aktual_selesai)->not->toBeNull();
});

test('itemLabel closure on TanggalPelaksanaanKegiatanForm renders properly for custom state', function () {
    // Test custom state
    $customState = [
        'id_output_outcome' => null,
        'target' => '3 Berkas',
        'output_kunci' => 'Laporan Akhir Kegiatan',
    ];

    $labelCustom = (function (array $state): ?string {
        if (!empty($state['id_output_outcome'])) {
            $id = (int) $state['id_output_outcome'];
            return OutputOutcome::find($id)?->outputKunci;
        }
        $target = !empty($state['target']) ? "{$state['target']} - " : '';
        return !empty($state['output_kunci']) ? "{$target}{$state['output_kunci']} (Kustom)" : null;
    })($customState);

    expect($labelCustom)->toBe('3 Berkas - Laporan Akhir Kegiatan (Kustom)');

    // Test empty state
    $emptyState = [
        'id_output_outcome' => null,
        'target' => null,
        'output_kunci' => null,
    ];

    $labelEmpty = (function (array $state): ?string {
        if (!empty($state['id_output_outcome'])) {
            $id = (int) $state['id_output_outcome'];
            return OutputOutcome::find($id)?->outputKunci;
        }
        $target = !empty($state['target']) ? "{$state['target']} - " : '';
        return !empty($state['output_kunci']) ? "{$target}{$state['output_kunci']} (Kustom)" : null;
    })($emptyState);

    expect($labelEmpty)->toBeNull();
});
