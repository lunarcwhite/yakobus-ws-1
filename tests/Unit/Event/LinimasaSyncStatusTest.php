<?php

namespace Tests\Unit\Event;

use App\Models\LinimasaEventFrekuensi;
use App\Models\LinimasaProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Event\EventDataSyncHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    $tablesToDrop = [
        'linimasa_event_frekuensis',
        'linimasa_program_kerjas',
        'tanggal_frekuensi_pelaksanaan_projects',
        'tanggal_pelaksanaan_kegiatan',
        'daftar_materis',
        'panitia_program_kerjas',
        'kebutuhan_events',
        'rundown_tanggals',
        'daftar_sdm_bukan_panitias',
        'daftar_materi_event_frekuensis',
        'panitia_event_frekuensis',
        'kebutuhan_event_frekuensis',
        'rundown_tanggal_frekuensis',
        'daftar_sdm_event_frekuensis',
        'panitia_event_frekuensi_persiapans',
        'daftar_materi_event_frekuensi_persiapans',
        'daftar_sdm_event_frekuensi_persiapans',
        'kebutuhan_event_frekuensi_persiapans',
        'rundown_tanggal_frekuensi_persiapans',
    ];

    foreach ($tablesToDrop as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('nama_sub_kegiatan')->nullable();
        $table->date('tanggal_mulai_kegiatan')->nullable();
        $table->date('tanggal_selesai_kegiatan')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->integer('frekuensi')->default(0);
        $table->string('lokasi_kegiatan')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('lokasi_kegiatan')->nullable();
        $table->string('nama_sub_kegiatan')->nullable();
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->integer('status_perencanaan')->nullable();
        $table->integer('status_persiapan')->nullable();
        $table->timestamp('pelaksanaan_submitted_at')->nullable();
        $table->timestamps();
    });

    Schema::create('linimasa_program_kerjas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->date('rencana_mulai')->nullable();
        $table->date('rencana_selesai')->nullable();
        $table->text('kegiatan')->nullable();
        $table->text('output')->nullable();
        $table->date('aktual_selesai')->nullable();
        $table->string('url_file')->nullable();
        $table->boolean('status')->nullable();
        $table->string('input_phase')->nullable();
        $table->string('slug')->nullable();
        $table->timestamps();
    });

    Schema::create('linimasa_event_frekuensis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->date('rencana_mulai')->nullable();
        $table->date('rencana_selesai')->nullable();
        $table->text('kegiatan')->nullable();
        $table->text('output')->nullable();
        $table->date('aktual_selesai')->nullable();
        $table->string('url_file')->nullable();
        $table->boolean('status')->nullable();
        $table->string('input_phase')->nullable();
        $table->string('slug')->nullable();
        $table->timestamps();
    });

    // Stub tables for parent relations checked by EventDataSyncHelper
    foreach ([
        'daftar_materis',
        'panitia_program_kerjas',
        'kebutuhan_events',
        'rundown_tanggals',
        'daftar_sdm_bukan_panitias',
    ] as $tableName) {
        Schema::create($tableName, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->timestamps();
        });
    }

    // Stub tables for child relations
    foreach ([
        'daftar_materi_event_frekuensis',
        'panitia_event_frekuensis',
        'kebutuhan_event_frekuensis',
        'rundown_tanggal_frekuensis',
        'daftar_sdm_event_frekuensis',
        'panitia_event_frekuensi_persiapans',
        'daftar_materi_event_frekuensi_persiapans',
        'daftar_sdm_event_frekuensi_persiapans',
        'kebutuhan_event_frekuensi_persiapans',
        'rundown_tanggal_frekuensi_persiapans',
    ] as $tableName) {
        Schema::create($tableName, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }
});

test('LinimasaEventFrekuensi preserves status 1 and aktual_selesai when created without url_file', function () {
    $task = LinimasaEventFrekuensi::create([
        'id_tgl_frekuensi' => 10,
        'kegiatan' => 'Membuat tujuan event',
        'output' => 'Tujuan event',
        'input_phase' => 'Planning',
        'status' => 1,
        'aktual_selesai' => '2026-08-27',
        'url_file' => null,
    ]);

    expect((int) $task->status)->toBe(1)
        ->and($task->aktual_selesai)->toBe('2026-08-27');
});

test('LinimasaProgramKerja preserves status 1 and aktual_selesai when created without url_file', function () {
    $task = LinimasaProgramKerja::withoutGlobalScopes()->create([
        'id_tanggal_pelaksanaan_kegiatan' => 20,
        'kegiatan' => 'Sinkronisasi budget event',
        'output' => 'Budget event tersinkronisasi',
        'input_phase' => 'Planning',
        'status' => 1,
        'aktual_selesai' => '2026-09-04',
        'url_file' => null,
    ]);

    expect((int) $task->status)->toBe(1)
        ->and($task->aktual_selesai)->toBe('2026-09-04');
});

test('LinimasaEventFrekuensi resets status and aktual_selesai only when an existing file is removed', function () {
    // 1. Buat record dengan file
    $task = LinimasaEventFrekuensi::create([
        'id_tgl_frekuensi' => 10,
        'kegiatan' => 'Laporan Khusus',
        'url_file' => 'linimasa/persiapan/bukti.pdf',
    ]);

    expect((int) $task->status)->toBe(1)
        ->and($task->aktual_selesai)->not->toBeNull();

    // 2. User menghapus file dari form
    $task->update([
        'url_file' => null,
    ]);

    expect((int) $task->status)->toBe(0)
        ->and($task->aktual_selesai)->toBeNull();
});

test('LinimasaProgramKerja resets status and aktual_selesai only when an existing file is removed', function () {
    // 1. Buat record dengan file
    $task = LinimasaProgramKerja::withoutGlobalScopes()->create([
        'id_tanggal_pelaksanaan_kegiatan' => 20,
        'kegiatan' => 'Laporan Perencanaan',
        'url_file' => 'linimasa/perencanaan/bukti.pdf',
    ]);

    expect((int) $task->status)->toBe(1)
        ->and($task->aktual_selesai)->not->toBeNull();

    // 2. User menghapus file dari form
    $task->update([
        'url_file' => null,
    ]);

    expect((int) $task->status)->toBe(0)
        ->and($task->aktual_selesai)->toBeNull();
});

test('EventDataSyncHelper copyDataToFirstFrekuensi preserves linimasa status and aktual_selesai from parent blueprint', function () {
    $parent = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Retret',
        'tanggal_mulai_kegiatan' => '2026-09-30',
        'tanggal_selesai_kegiatan' => '2026-09-30',
    ]);

    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $parent->id,
        'tanggal_mulai' => '2026-09-30',
        'tanggal_selesai' => '2026-09-30',
    ]);

    // Parent memiliki linimasa Planning yang sudah selesai
    LinimasaProgramKerja::withoutGlobalScopes()->create([
        'id_tanggal_pelaksanaan_kegiatan' => $parent->id,
        'kegiatan' => 'Membuat tujuan event',
        'output' => 'Tujuan event',
        'input_phase' => 'Planning',
        'status' => 1,
        'aktual_selesai' => '2026-08-27',
        'url_file' => null,
    ]);

    LinimasaProgramKerja::withoutGlobalScopes()->create([
        'id_tanggal_pelaksanaan_kegiatan' => $parent->id,
        'kegiatan' => 'Sinkronisasi budget event',
        'output' => 'Budget tersinkron',
        'input_phase' => 'Planning',
        'status' => 1,
        'aktual_selesai' => '2026-09-04',
        'url_file' => null,
    ]);

    // Jalankan copy data
    EventDataSyncHelper::copyDataToFirstFrekuensi($parent);

    // Verifikasi data pada frekuensi pertama
    $tujuanTask = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $frekuensi->id)
        ->where('kegiatan', 'Membuat tujuan event')
        ->first();

    $budgetTask = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $frekuensi->id)
        ->where('kegiatan', 'Sinkronisasi budget event')
        ->first();

    expect($tujuanTask)->not->toBeNull()
        ->and((int) $tujuanTask->status)->toBe(1)
        ->and($tujuanTask->aktual_selesai)->toBe('2026-08-27');

    expect($budgetTask)->not->toBeNull()
        ->and((int) $budgetTask->status)->toBe(1)
        ->and($budgetTask->aktual_selesai)->toBe('2026-09-04');
});

test('Super Admin sync logic synchronizes completed planning tasks from parent blueprint to frequency', function () {
    $parent = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Rekoleksi',
        'tanggal_mulai_kegiatan' => '2026-09-30',
        'tanggal_selesai_kegiatan' => '2026-09-30',
    ]);

    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $parent->id,
        'tanggal_mulai' => '2026-09-30',
        'tanggal_selesai' => '2026-09-30',
    ]);

    // Di induk: sudah selesai
    LinimasaProgramKerja::withoutGlobalScopes()->create([
        'id_tanggal_pelaksanaan_kegiatan' => $parent->id,
        'kegiatan' => 'Membuat panitia event',
        'output' => 'Panitia lengkap',
        'input_phase' => 'Planning',
        'status' => 1,
        'aktual_selesai' => '2026-08-27',
        'url_file' => null,
    ]);

    // Di anak: sempat tertinggal status 0
    $childTask = LinimasaEventFrekuensi::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'kegiatan' => 'Membuat panitia event',
        'output' => 'Panitia lengkap',
        'input_phase' => 'Planning',
        'status' => 0,
        'aktual_selesai' => null,
        'url_file' => null,
    ]);

    expect((int) $childTask->status)->toBe(0);

    // Simulasikan logika syncStatusFromBlueprint
    $parentTasks = $parent->linimasaProgramKerja()
        ->withoutGlobalScopes()
        ->where(function ($q) {
            $q->where('status', 1)->orWhereNotNull('aktual_selesai');
        })
        ->get();

    foreach ($parentTasks as $pTask) {
        $match = $frekuensi->linimasaProgramKerja()
            ->where('kegiatan', $pTask->kegiatan)
            ->first();

        if ($match) {
            $match->updateQuietly([
                'status' => 1,
                'aktual_selesai' => $pTask->aktual_selesai ?? now()->toDateString(),
            ]);
        }
    }

    $childTask->refresh();
    expect((int) $childTask->status)->toBe(1)
        ->and($childTask->aktual_selesai)->toBe('2026-08-27');
});

test('syncStatusFromBlueprint creates missing completed tasks from parent blueprint to frequency', function () {
    $parent = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event LDKS',
        'tanggal_mulai_kegiatan' => '2026-10-10',
        'tanggal_selesai_kegiatan' => '2026-10-12',
    ]);

    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $parent->id,
        'tanggal_mulai' => '2026-10-10',
        'tanggal_selesai' => '2026-10-12',
    ]);

    // Parent has a completed task that child does NOT have at all
    LinimasaProgramKerja::withoutGlobalScopes()->create([
        'id_tanggal_pelaksanaan_kegiatan' => $parent->id,
        'kegiatan' => 'Melengkapi data event (lokasi, output kunci, dll)',
        'output' => 'Data event lengkap',
        'input_phase' => 'Planning',
        'status' => 1,
        'aktual_selesai' => '2026-09-15',
        'url_file' => null,
    ]);

    expect($frekuensi->linimasaProgramKerja()->count())->toBe(0);

    // Run syncStatusFromBlueprint logic
    $parentTasks = $parent->linimasaProgramKerja()
        ->withoutGlobalScopes()
        ->where(function ($q) {
            $q->where('status', 1)->orWhereNotNull('aktual_selesai');
        })
        ->whereIn('input_phase', ['Planning', 'Design'])
        ->get();

    foreach ($parentTasks as $pTask) {
        $match = $frekuensi->linimasaProgramKerja()
            ->where('kegiatan', $pTask->kegiatan)
            ->first();

        if ($match) {
            $match->updateQuietly([
                'status' => 1,
                'aktual_selesai' => $pTask->aktual_selesai ?? now()->toDateString(),
            ]);
        } else {
            LinimasaEventFrekuensi::create([
                'id_tgl_frekuensi' => $frekuensi->id,
                'id_aktivitas_kunci' => $pTask->id_aktivitas_kunci,
                'id_employee' => $pTask->id_employee,
                'kegiatan' => $pTask->kegiatan,
                'output' => $pTask->output,
                'rencana_mulai' => $frekuensi->tanggal_mulai,
                'rencana_selesai' => $frekuensi->tanggal_selesai,
                'aktual_selesai' => $pTask->aktual_selesai ?? now()->toDateString(),
                'status' => 1,
                'input_phase' => $pTask->input_phase ?? 'Planning',
                'slug' => $pTask->slug,
            ]);
        }
    }

    $created = $frekuensi->linimasaProgramKerja()->where('kegiatan', 'Melengkapi data event (lokasi, output kunci, dll)')->first();
    expect($created)->not->toBeNull()
        ->and((int) $created->status)->toBe(1)
        ->and($created->aktual_selesai)->toBe('2026-09-15');
});

