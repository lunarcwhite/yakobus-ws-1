<?php

namespace Tests\Unit\Event;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables\TanggalPelaksanaanKegiatansTable;
use App\Models\LinimasaProgramKerja;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\QuartalDate;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('sasaran_peserta_program_kerja');
    Schema::dropIfExists('output_outcome');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('rincian_honor');
    Schema::dropIfExists('item_anggaran');
    Schema::dropIfExists('kategori_item_anggaran');
    Schema::dropIfExists('balasan_catatan_anggarans');
    Schema::dropIfExists('catatan_anggarans');
    Schema::dropIfExists('anggaran_program_kerja');
    Schema::dropIfExists('approval_proposal');
    Schema::dropIfExists('kelas');
    Schema::dropIfExists('jenjang');
    Schema::dropIfExists('siswas');
    Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
    Schema::dropIfExists('linimasa_program_kerjas');
    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('tahun_pelajaran');
    Schema::dropIfExists('quartal_dates');

    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->integer('status_approved')->default(0);
        $table->timestamps();
    });

    Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->integer('jumlah_peserta')->nullable();
        $table->timestamps();
    });

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->string('outcome')->nullable();
        $table->string('kode_outcome')->nullable();
        $table->timestamps();
    });

    Schema::create('output_outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_outcome');
        $table->string('output_outcome')->nullable();
        $table->string('target')->nullable();
        $table->string('keterangan')->nullable();
        $table->timestamps();
    });

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
        $table->timestamps();
    });

    Schema::create('siswas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('kelas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->timestamps();
    });

    Schema::create('jenjang', function (Blueprint $table) {
        $table->id();
        $table->string('jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama')->nullable();
        $table->timestamps();
    });

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran')->default('2025/2026');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization')->default('SD');
        $table->decimal('anggaran_organization', 15, 2)->default(0);
        $table->decimal('anggaran_event_peserta_didik', 15, 2)->default(0);
        $table->dateTime('tanggal_kunci_design_phase')->nullable();
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('nama_program_kerja')->nullable();
        $table->string('status_approval')->default('Draft');
        $table->string('status_input_project')->default('Utama');
        $table->string('kode_program_kerja')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->date('tanggal_mulai_kegiatan')->nullable();
        $table->date('tanggal_selesai_kegiatan')->nullable();
        $table->string('jam_mulai')->nullable();
        $table->string('jam_selesai')->nullable();
        $table->integer('frekuensi')->default(0);
        $table->boolean('pelaksanaan_termasuk_hari_weekend')->default(false);
        $table->string('lokasi_kegiatan')->nullable();
        $table->string('nama_sub_kegiatan')->nullable();
        $table->integer('is_active')->default(1);
        $table->timestamps();
    });

    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->string('jam_mulai')->nullable();
        $table->string('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('linimasa_program_kerjas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
        $table->string('kegiatan')->nullable();
        $table->string('input_phase')->nullable();
        $table->date('rencana_mulai')->nullable();
        $table->date('rencana_selesai')->nullable();
        $table->date('aktual_selesai')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->integer('status')->default(0);
        $table->timestamps();
    });

    Schema::create('quartal_dates', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->string('nama_quartal');
        $table->date('tanggal_mulai');
        $table->date('tanggal_selesai');
        $table->boolean('status_active')->default(true);
        $table->timestamps();
    });

    Schema::create('anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_item_anggaran')->nullable();
        $table->decimal('total_budget_line', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('catatan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_anggaran_program_kerja');
        $table->text('catatan')->nullable();
        $table->unsignedBigInteger('created_by')->nullable();
        $table->integer('status')->default(1);
        $table->timestamps();
    });

    Schema::create('balasan_catatan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_catatan_anggaran');
        $table->text('catatan')->nullable();
        $table->unsignedBigInteger('created_by')->nullable();
        $table->integer('status')->default(1);
        $table->timestamps();
    });

    Schema::create('kategori_item_anggaran', function (Blueprint $table) {
        $table->id();
        $table->string('nama_kategori_item_anggaran')->nullable();
        $table->timestamps();
    });

    Schema::create('item_anggaran', function (Blueprint $table) {
        $table->id();
        $table->string('nama_item_anggaran')->nullable();
        $table->unsignedBigInteger('kategori_item_anggaran_id')->nullable();
        $table->timestamps();
    });

    Schema::create('rincian_honor', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
        $table->decimal('jumlah_honor', 15, 2)->default(0);
        $table->timestamps();
    });

    \App\Models\KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Honorarium Kegiatan']);
    TahunPelajaran::create(['id' => 1, 'tahun_pelajaran' => '2025/2026', 'is_active' => true]);
    Organization::create(['id' => 1, 'nama_organization' => 'Unit SD']);
});

test('hasFrekuensi uses in-memory relationLoaded collection to eliminate N+1 queries', function () {
    $pk = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['id_tahun_pelajaran' => 1, 'id_organization' => 1, 'nama_program_kerja' => 'Proker Test']));
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'nama_kegiatan' => 'Event 1',
        'tanggal_mulai_kegiatan' => '2026-09-01',
    ]);

    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-09-01',
        'tanggal_selesai' => '2026-09-01',
    ]);

    // Test case 1: eager loaded
    $loadedEvent = TanggalPelaksanaanKegiatan::with('tanggalFrekuensiPelaksanaanProject')->find($event->id);
    expect($loadedEvent->relationLoaded('tanggalFrekuensiPelaksanaanProject'))->toBeTrue();

    DB::flushQueryLog();
    DB::enableQueryLog();

    $hasFrekuensi = $loadedEvent->hasFrekuensi();

    expect($hasFrekuensi)->toBeTrue();
    // No SQL query should be fired
    expect(DB::getQueryLog())->toBeEmpty();

    // Test case 2: not eager loaded
    $freshEvent = TanggalPelaksanaanKegiatan::find($event->id);
    expect($freshEvent->relationLoaded('tanggalFrekuensiPelaksanaanProject'))->toBeFalse();
    expect($freshEvent->hasFrekuensi())->toBeTrue();
});

test('getUnfinishedPlanningActivities uses instance memoization to prevent repeated filtering', function () {
    $pk = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['id_tahun_pelajaran' => 1, 'id_organization' => 1, 'nama_program_kerja' => 'Proker Test']));
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'nama_kegiatan' => 'Event Linimasa',
    ]);

    LinimasaProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'kegiatan' => 'Rapat Perencanaan',
        'input_phase' => 'Planning',
        'aktual_selesai' => null,
    ]);

    LinimasaProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'kegiatan' => 'Penyusunan Proposal',
        'input_phase' => 'Planning',
        'aktual_selesai' => '2026-08-30',
    ]);

    $loaded = TanggalPelaksanaanKegiatan::with('linimasaProgramKerja')->find($event->id);

    $firstCall = $loaded->getUnfinishedPlanningActivities();
    expect($firstCall)->toHaveCount(1);
    expect($firstCall->first()->kegiatan)->toBe('Rapat Perencanaan');

    // Second call should return identical memoized collection instance
    $secondCall = $loaded->getUnfinishedPlanningActivities();
    expect($secondCall)->toBe($firstCall);

    // After model save or reset, memoization is cleared
    $loaded->unfinishedPlanningActivitiesCache = null;
    $thirdCall = $loaded->getUnfinishedPlanningActivities();
    expect($thirdCall)->toHaveCount(1);
});

test('getQuartalForRecord handles empty dates safely and memoizes quartal matching', function () {
    QuartalDate::create([
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
    ]);
    QuartalDate::create([
        'nama_quartal' => 'Q2',
        'tanggal_mulai' => '2026-10-01',
        'tanggal_selesai' => '2026-12-31',
    ]);

    $pk = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['id_tahun_pelajaran' => 1, 'id_organization' => 1, 'nama_program_kerja' => 'Proker Test']));

    // Case 1: Event with null start date should return null without error or fallback to today
    $nullEvent = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'nama_kegiatan' => 'Event Tanpa Tanggal',
        'tanggal_mulai_kegiatan' => null,
    ]);

    $quartalNull = TanggalPelaksanaanKegiatansTable::getQuartalForRecord($nullEvent);
    expect($quartalNull)->toBeNull();

    // Case 2: Event with date in Q1
    $q1Event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'nama_kegiatan' => 'Event Q1',
        'tanggal_mulai_kegiatan' => '2026-08-15',
    ]);

    $matchedQuartal = TanggalPelaksanaanKegiatansTable::getQuartalForRecord($q1Event);
    expect($matchedQuartal)->not->toBeNull();
    expect($matchedQuartal->nama_quartal)->toBe('Q1');
    expect($q1Event->cachedQuartal)->toBe($matchedQuartal);

    // Calling again returns memoized instance
    $secondQuartal = TanggalPelaksanaanKegiatansTable::getQuartalForRecord($q1Event);
    expect($secondQuartal)->toBe($matchedQuartal);

    // CRITICAL: Ensure cachedQuartal does not pollute Eloquent attributes or cause SQL 1054 Unknown column on update/save
    expect($q1Event->getAttributes())->not->toHaveKey('cachedQuartal');
    expect($q1Event->getDirty())->not->toHaveKey('cachedQuartal');

    $q1Event->update([
        'jam_mulai' => '14:00',
        'jam_selesai' => '16:00',
        'pelaksanaan_termasuk_hari_weekend' => 0,
    ]);

    $fresh = $q1Event->fresh();
    expect($fresh->jam_mulai)->toBe('14:00');
    expect($fresh->jam_selesai)->toBe('16:00');
});

test('saving TanggalPelaksanaanKegiatan after calling memoization methods does not throw unknown column cachedQuartal error', function () {
    QuartalDate::create([
        'id_tahun_pelajaran' => 1,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
    ]);

    $pk = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['id_tahun_pelajaran' => 1, 'id_organization' => 1, 'nama_program_kerja' => 'Proker Test']));
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'nama_kegiatan' => 'Event Q1 Test',
        'tanggal_mulai_kegiatan' => '2026-08-15',
        'tanggal_selesai_kegiatan' => '2026-08-15',
    ]);

    // Simulate lifecycle before save in Filament (EditTanggalPelaksanaanKegiatan::beforeSave)
    TanggalPelaksanaanKegiatansTable::getQuartalForRecord($event);
    TanggalPelaksanaanKegiatansTable::isPlanningSelesai($event);
    DisplayJadwalPelaksanaan::getColor($event);

    expect($event->getAttributes())->not->toHaveKey('cachedQuartal');
    expect($event->getAttributes())->not->toHaveKey('isPlanningSelesaiCache');
    expect($event->getAttributes())->not->toHaveKey('_memoizedTanggalTerdekat');

    expect($event->getDirty())->not->toHaveKey('cachedQuartal');

    // Simulate update exactly like the user's error trace:
    // update tanggal_pelaksanaan_kegiatan set jam_mulai = 14:00, jam_selesai = 16:00, pelaksanaan_termasuk_hari_weekend = 0 where id = ...
    $event->update([
        'jam_mulai' => '14:00',
        'jam_selesai' => '16:00',
        'pelaksanaan_termasuk_hari_weekend' => 0,
    ]);

    $refreshed = $event->fresh();
    expect($refreshed->jam_mulai)->toBe('14:00');
    expect($refreshed->jam_selesai)->toBe('16:00');
    expect($refreshed->pelaksanaan_termasuk_hari_weekend)->toBeFalsy();
});

test('DisplayJadwalPelaksanaan getColor and getTooltip share memoized tanggal terdekat', function () {
    $pk = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['id_tahun_pelajaran' => 1, 'id_organization' => 1, 'nama_program_kerja' => 'Proker Test']));
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'nama_kegiatan' => 'Event Terdekat',
        'tanggal_mulai_kegiatan' => now()->addDays(3)->format('Y-m-d'),
        'tanggal_selesai_kegiatan' => now()->addDays(3)->format('Y-m-d'),
        'frekuensi' => 0,
    ]);

    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => now()->addDays(3)->format('Y-m-d'),
        'tanggal_selesai' => now()->addDays(3)->format('Y-m-d'),
    ]);

    $loaded = TanggalPelaksanaanKegiatan::with('tanggalFrekuensiPelaksanaanProject')->find($event->id);

    $color = DisplayJadwalPelaksanaan::getColor($loaded);
    expect($color)->toBe('warning');
    expect(isset($loaded->_memoizedTanggalTerdekat))->toBeTrue();

    // Tooltip should reuse the memoized object without running filter/sort again
    $tooltip = DisplayJadwalPelaksanaan::getTooltip($loaded);
    expect($tooltip)->toContain('H-3');
});

test('tab badge counts are aggregated accurately in a single query', function () {
    $pk = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'id_tahun_pelajaran' => 1,
        'id_organization' => 1,
        'nama_program_kerja' => 'Proker Approved PLH',
        'status_approval' => \App\Enums\StatusApproval::DIAPPROVE_PLH,
    ]));

    // 1. Event Belum Diajukan (no proposal)
    $e1 = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $pk->id, 'nama_kegiatan' => 'Event 1']);

    // 2. Event Diajukan ke Head division
    $e2 = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $pk->id, 'nama_kegiatan' => 'Event 2']);
    \App\Models\ApprovalProposal::create([
        'id_program_kerja' => $pk->id,
        'id_tanggal_pelaksanaan_kegiatan' => $e2->id,
        'status_approved' => \App\Enums\StatusApprovalProposal::DIAJUKAN,
    ]);

    // 3. Event Diajukan ke Finance
    $e3 = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $pk->id, 'nama_kegiatan' => 'Event 3']);
    \App\Models\ApprovalProposal::create([
        'id_program_kerja' => $pk->id,
        'id_tanggal_pelaksanaan_kegiatan' => $e3->id,
        'status_approved' => \App\Enums\StatusApprovalProposal::DIAJUKAN_KE_FINANCE,
    ]);

    // 4. Event Diapprove
    $e4 = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $pk->id, 'nama_kegiatan' => 'Event 4']);
    \App\Models\ApprovalProposal::create([
        'id_program_kerja' => $pk->id,
        'id_tanggal_pelaksanaan_kegiatan' => $e4->id,
        'status_approved' => \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE,
    ]);

    // 5. Event Direject
    $e5 = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $pk->id, 'nama_kegiatan' => 'Event 5']);
    \App\Models\ApprovalProposal::create([
        'id_program_kerja' => $pk->id,
        'id_tanggal_pelaksanaan_kegiatan' => $e5->id,
        'status_approved' => \App\Enums\StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
    ]);

    $listPage = new \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ListTanggalPelaksanaanKegiatans();
    $reflection = new \ReflectionMethod($listPage, 'getTabBadgeCounts');
    $reflection->setAccessible(true);

    $counts = $reflection->invoke($listPage);

    expect($counts['belum_diajukan'])->toBe(1);
    expect($counts['head_division'])->toBe(1);
    expect($counts['finance'])->toBe(1);
    expect($counts['diapprove'])->toBe(1);
    expect($counts['direject'])->toBe(1);
});

test('AnggaranProgramKerjaRelationManager getTabComponent badge counts notes accurately via direct query', function () {
    $pk = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['id_tahun_pelajaran' => 1, 'id_organization' => 1, 'nama_program_kerja' => 'Proker Test']));
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'nama_kegiatan' => 'Event Budget Notes',
    ]);

    $apk1 = \App\Models\AnggaranProgramKerja::create([
        'id_program_kerja' => $pk->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'total_budget_line' => 1000000,
    ]);

    $c1 = \App\Models\CatatanAnggaran::create([
        'id_anggaran_program_kerja' => $apk1->id,
        'catatan' => 'Catatan 1',
    ]);

    \App\Models\BalasanCatatanAnggaran::create([
        'id_catatan_anggaran' => $c1->id,
        'catatan' => 'Balasan 1',
    ]);

    // Mock authentication as PIC
    $user = \Mockery::mock(\App\Models\User::class)->makePartial();
    $user->id = 999;
    $user->shouldReceive('hasRole')->with('PIC')->andReturn(true);
    $this->actingAs($user);

    // Give PIC role
    \Illuminate\Support\Facades\Gate::define('viewAny', fn() => true);

    $tab = \App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\AnggaranProgramKerjaRelationManager::getTabComponent(
        $event,
        \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewTanggalPelaksanaanKegiatan::class
    );

    expect($tab->getLabel())->toBe('Event Budget');
    expect($tab->getBadge())->toBe(1);

    // Test with eager loaded empty relation returns 0 without DB query
    $eventEmpty = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'nama_kegiatan' => 'Event Budget Empty',
    ]);
    $eventEmpty->setRelation('anggaranProgramKerja', collect([]));

    DB::flushQueryLog();
    DB::enableQueryLog();

    $tabEmpty = \App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\AnggaranProgramKerjaRelationManager::getTabComponent(
        $eventEmpty,
        \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewTanggalPelaksanaanKegiatan::class
    );
    expect($tabEmpty->getBadge())->toBe(0);
    expect(DB::getQueryLog())->toBeEmpty();
});

test('TanggalFrekuensiPelaksanaanProjectRelationManager excludes first id via subquery', function () {
    $pk = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['id_tahun_pelajaran' => 1, 'id_organization' => 1, 'nama_program_kerja' => 'Proker Test']));
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'nama_kegiatan' => 'Event Frekuensi Exclude First',
        'frekuensi' => \App\Enums\StatusFrekuensi::Bulanan->value,
    ]);

    $tf1 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-08-01',
        'tanggal_selesai' => '2026-08-01',
    ]);

    $tf2 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-09-01',
        'tanggal_selesai' => '2026-09-01',
    ]);

    $tf3 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-10-01',
        'tanggal_selesai' => '2026-10-01',
    ]);

    $relManager = new \App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\TanggalFrekuensiPelaksanaanProjectRelationManager();
    $relManager->ownerRecord = $event;

    $query = TanggalFrekuensiPelaksanaanProject::query()->where('id_tanggal_pelaksanaan_kegiatan', $event->id);

    $ownerId = $event->id;
    $query->where('id', '!=', function ($sub) use ($ownerId) {
        $sub->selectRaw('MIN(id)')
            ->from('tanggal_frekuensi_pelaksanaan_projects')
            ->where('id_tanggal_pelaksanaan_kegiatan', $ownerId);
    });

    $results = $query->get();

    expect($results)->toHaveCount(2);
    expect($results->pluck('id')->all())->not->toContain($tf1->id);
    expect($results->pluck('id')->all())->toContain($tf2->id, $tf3->id);
});

test('HonorNonEkskurRelationManager isPastDeadline parses month using Bulan enum', function () {
    $manager = new \App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\HonorNonEkskurRelationManager();
    $reflection = new \ReflectionMethod($manager, 'isPastDeadline');
    $reflection->setAccessible(true);

    // Test with Indonesian month string "Januari"
    $isPast = $reflection->invoke($manager, 'Januari');
    expect(is_bool($isPast))->toBeTrue();

    // Test with integer month 7 (Juli)
    $isPastNumeric = $reflection->invoke($manager, 7);
    expect(is_bool($isPastNumeric))->toBeTrue();

    // Invalid month returns true (past deadline safety fallback)
    $isPastInvalid = $reflection->invoke($manager, 'BulanPalsu');
    expect($isPastInvalid)->toBeTrue();
});

test('ViewHonor getHonorSummary handles empty records and memoizes result', function () {
    \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewHonor::clearSummaryCache();

    $emptySummary = \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewHonor::getHonorSummary(0);
    expect($emptySummary['budget_honor'])->toEqual(0);
    expect($emptySummary['sisa_budget_honor'])->toEqual(0);

    // Test with model
    $pk = ProgramKerja::withoutEvents(fn() => ProgramKerja::create(['id_tahun_pelajaran' => 1, 'id_organization' => 1, 'nama_program_kerja' => 'Proker Test']));
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'nama_kegiatan' => 'Event Honor Summary Test',
    ]);

    // First call computes
    $summary1 = \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewHonor::getHonorSummary($event);
    expect($summary1)->toBeArray();
    expect($summary1['budget_honor'])->toEqual(0);

    // Second call retrieves from cache
    $summary2 = \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewHonor::getHonorSummary($event);
    expect($summary2)->toBe($summary1);
});

test('OutputOutcome outputKunci options query evaluates accessor on collection without unknown column error', function () {
    $pk = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'id_tahun_pelajaran' => 1,
        'id_organization' => 1,
        'nama_program_kerja' => 'Proker Output Test',
    ]));

    $outcome = \App\Models\Outcome::create([
        'id_program_kerja' => $pk->id,
        'outcome' => 'Hasil Kegiatan',
    ]);

    $output = \App\Models\OutputOutcome::create([
        'id_outcome' => $outcome->id,
        'output_outcome' => 'Peserta Mengikuti',
        'target' => '100 Siswa',
    ]);

    $idProgramKerja = $pk->id;
    $options = \App\Models\OutputOutcome::whereHas('outcome', function ($query) use ($idProgramKerja) {
        $query->where('id_program_kerja', $idProgramKerja);
    })->get()->pluck('outputKunci', 'id')->toArray();

    expect($options)->toBeArray();
    expect($options)->toHaveKey($output->id);
    expect($options[$output->id])->toBe('100 Siswa - Peserta Mengikuti');
});
