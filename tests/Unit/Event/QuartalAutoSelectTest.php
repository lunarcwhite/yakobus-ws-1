<?php

use App\Models\QuartalDate;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    \Illuminate\Database\Eloquent\Model::unguard();

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('quartal_dates')) {
        Schema::create('quartal_dates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_quartal')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->boolean('status_active')->default(0);
            $table->timestamps();
        });
    } elseif (!Schema::hasColumn('quartal_dates', 'id_tahun_pelajaran')) {
        Schema::table('quartal_dates', function (Blueprint $table) {
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable()->after('id');
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->integer('status_approval')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->integer('frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->integer('status_perencanaan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('linimasa_program_kerjas')) {
        Schema::create('linimasa_program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('input_phase')->nullable();
            $table->date('aktual_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('approval_proposal')) {
        Schema::create('approval_proposal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->integer('status_approved')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tahun_pelajaran_id')->nullable();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    QuartalDate::truncate();
    \App\Models\ProgramKerja::truncate();
    \App\Models\TanggalPelaksanaanKegiatan::truncate();
    \App\Models\TanggalFrekuensiPelaksanaanProject::truncate();
    \App\Models\LinimasaProgramKerja::truncate();
    \App\Models\ApprovalProposal::truncate();

    QuartalDate::create([
        'id' => 1,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
        'status_active' => 0,
    ]);
    QuartalDate::create([
        'id' => 2,
        'nama_quartal' => 'Q2',
        'tanggal_mulai' => '2026-10-01',
        'tanggal_selesai' => '2026-12-31',
        'status_active' => 0,
    ]);
    QuartalDate::create([
        'id' => 3,
        'nama_quartal' => 'Q3',
        'tanggal_mulai' => '2027-01-01',
        'tanggal_selesai' => '2027-03-31',
        'status_active' => 0,
    ]);
    QuartalDate::create([
        'id' => 4,
        'nama_quartal' => 'Q4',
        'tanggal_mulai' => '2027-04-01',
        'tanggal_selesai' => '2027-06-30',
        'status_active' => 0,
    ]);
});

afterEach(function () {
    Carbon::setTestNow();
});

test('auto select quartal selects Q1 before H-1 month of Q2', function () {
    // 31 Agustus 2026: Masih dalam Q1 dan belum masuk 1 September (H-1 bulan Q2)
    Carbon::setTestNow('2026-08-31');

    $selected = QuartalDate::getAutoSelectQuartal();
    expect($selected)->not->toBeNull()
        ->and($selected->id)->toBe(1)
        ->and($selected->nama_quartal)->toBe('Q1');

    expect(QuartalDate::getAutoSelectId())->toBe(1);
});

test('auto select quartal switches to Q2 on H-1 month of Q2 start date', function () {
    // 1 September 2026: Tepat H-1 bulan sebelum Q2 (mulai 1 Oktober 2026)
    Carbon::setTestNow('2026-09-01');

    $selected = QuartalDate::getAutoSelectQuartal();
    expect($selected)->not->toBeNull()
        ->and($selected->id)->toBe(2)
        ->and($selected->nama_quartal)->toBe('Q2');

    expect(QuartalDate::getAutoSelectId())->toBe(2);
});

test('auto select quartal remains Q2 throughout September, October, and November', function () {
    // Pertengahan September
    Carbon::setTestNow('2026-09-15');
    expect(QuartalDate::getAutoSelectId())->toBe(2);

    // Tanggal mulai pelaksanaan Q2
    Carbon::setTestNow('2026-10-01');
    expect(QuartalDate::getAutoSelectId())->toBe(2);

    // Akhir November (sebelum 1 Desember H-1 bulan Q3)
    Carbon::setTestNow('2026-11-30');
    expect(QuartalDate::getAutoSelectId())->toBe(2);
});

test('auto select quartal switches to Q3 on H-1 month of Q3 start date', function () {
    // 1 Desember 2026: Tepat H-1 bulan sebelum Q3 (mulai 1 Januari 2027)
    Carbon::setTestNow('2026-12-01');

    $selected = QuartalDate::getAutoSelectQuartal();
    expect($selected)->not->toBeNull()
        ->and($selected->id)->toBe(3)
        ->and($selected->nama_quartal)->toBe('Q3');

    // Berlanjut sampai akhir Februari 2027
    Carbon::setTestNow('2027-02-28');
    expect(QuartalDate::getAutoSelectId())->toBe(3);
});

test('auto select quartal switches to Q4 on H-1 month of Q4 start date', function () {
    // 1 Maret 2027: Tepat H-1 bulan sebelum Q4 (mulai 1 April 2027)
    Carbon::setTestNow('2027-03-01');

    $selected = QuartalDate::getAutoSelectQuartal();
    expect($selected)->not->toBeNull()
        ->and($selected->id)->toBe(4)
        ->and($selected->nama_quartal)->toBe('Q4');

    // Berlanjut sampai akhir Mei 2027
    Carbon::setTestNow('2027-05-31');
    expect(QuartalDate::getAutoSelectId())->toBe(4);
});

test('auto select quartal accepts explicit date parameter', function () {
    $dateQ2 = Carbon::parse('2026-09-10');
    expect(QuartalDate::getAutoSelectId($dateQ2))->toBe(2);

    $dateQ3 = Carbon::parse('2026-12-15');
    expect(QuartalDate::getAutoSelectId($dateQ3))->toBe(3);
});

test('auto select quartal handles empty table gracefully without error', function () {
    QuartalDate::truncate();

    expect(QuartalDate::getAutoSelectQuartal())->toBeNull();
    expect(QuartalDate::getAutoSelectId())->toBeNull();
});

test('QuartalDate getFilterOptions formats options with date ranges', function () {
    $options = QuartalDate::getFilterOptions();

    expect($options)->toBeArray()
        ->and($options)->toHaveKey(1)
        ->and($options[1])->toContain('Q1')
        ->and($options)->toHaveKey(2)
        ->and($options[2])->toContain('Q2');
});

test('QuartalSelectFilter initializes with proper defaults and custom relationship configuration', function () {
    Carbon::setTestNow('2026-09-01');

    $livewire = Mockery::mock(\Filament\Tables\Contracts\HasTable::class);
    $livewire->shouldReceive('getTableFilterState')->andReturn(['value' => null]);
    $table = new \Filament\Tables\Table($livewire);

    $filter = \App\Filament\Filters\QuartalSelectFilter::make()->table($table);

    expect($filter->getName())->toBe('quartal_filter');
    expect($filter->getLabel())->toBe('Filter Quartal');
    expect($filter->getDefaultState())->toBe(2);

    $filterWithoutDefault = \App\Filament\Filters\QuartalSelectFilter::make()
        ->table($table)
        ->withoutDefault();
    expect($filterWithoutDefault->getDefaultState())->toBeNull();

    $filterWithRel = \App\Filament\Filters\QuartalSelectFilter::make()
        ->forRelationship('tanggalFrekuensiPelaksanaanProject', 'tanggal_mulai');
    expect($filterWithRel)->toBeInstanceOf(\App\Filament\Filters\QuartalSelectFilter::class);
});

test('QuartalDate belongs to TahunPelajaran and TahunPelajaran has many quartalDates', function () {
    \App\Models\TahunPelajaran::truncate();
    $tp = \App\Models\TahunPelajaran::create([
        'id' => 10,
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $qd = QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1-Test',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
        'status_active' => 1,
    ]);

    expect($qd->tahunPelajaran)->not->toBeNull()
        ->and($qd->tahunPelajaran->id)->toBe(10)
        ->and($qd->tahunPelajaran->tahun_pelajaran)->toBe('2026/2027');

    expect($tp->quartalDates)->toHaveCount(1)
        ->and($tp->quartalDates->first()->id)->toBe($qd->id);
});

test('QuartalDate automatically scopes by active tahun pelajaran', function () {
    \App\Models\TahunPelajaran::truncate();
    $tp1 = \App\Models\TahunPelajaran::create([
        'id' => 1,
        'tahun_pelajaran' => '2025/2026',
        'is_active' => false,
    ]);
    $tp2 = \App\Models\TahunPelajaran::create([
        'id' => 2,
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    QuartalDate::truncate();

    // Buat data untuk TP 1
    QuartalDate::withoutGlobalScopes()->create([
        'id_tahun_pelajaran' => $tp1->id,
        'nama_quartal' => 'Q1 TP1',
        'tanggal_mulai' => '2025-07-01',
        'tanggal_selesai' => '2025-09-30',
    ]);

    // Buat data untuk TP 2
    QuartalDate::withoutGlobalScopes()->create([
        'id_tahun_pelajaran' => $tp2->id,
        'nama_quartal' => 'Q1 TP2',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
    ]);

    // Karena TP 2 adalah yang aktif, query default QuartalDate hanya mengambil milik TP 2
    $activeQuartals = QuartalDate::all();
    expect($activeQuartals)->toHaveCount(1)
        ->and($activeQuartals->first()->nama_quartal)->toBe('Q1 TP2');

    // withoutGlobalScopes mengambil semua
    expect(QuartalDate::withoutGlobalScopes()->count())->toBe(2);
});

function setupKegiatanFixtures(): void {
    \App\Models\TanggalPelaksanaanKegiatan::truncate();
    \App\Models\TanggalFrekuensiPelaksanaanProject::truncate();
    \App\Models\LinimasaProgramKerja::truncate();
    \App\Models\ApprovalProposal::truncate();

    // 1. Event di Q2 (2026-10-15)
    $eventQ2 = \App\Models\TanggalPelaksanaanKegiatan::create([
        'id' => 101,
        'nama_kegiatan' => 'Event Q2',
        'tanggal_mulai_kegiatan' => '2026-10-15',
        'tanggal_selesai_kegiatan' => '2026-10-16',
    ]);
    \App\Models\TanggalFrekuensiPelaksanaanProject::create([
        'id' => 201,
        'id_tanggal_pelaksanaan_kegiatan' => $eventQ2->id,
        'tanggal_mulai' => '2026-10-15',
        'tanggal_selesai' => '2026-10-16',
    ]);

    // 2. Event di Q1 (2026-08-15) tapi perencanaannya BELUM selesai (belum ada linimasa)
    $eventQ1Unfinished = \App\Models\TanggalPelaksanaanKegiatan::create([
        'id' => 102,
        'nama_kegiatan' => 'Event Q1 Belum Selesai',
        'tanggal_mulai_kegiatan' => '2026-08-15',
        'tanggal_selesai_kegiatan' => '2026-08-16',
    ]);
    \App\Models\TanggalFrekuensiPelaksanaanProject::create([
        'id' => 202,
        'id_tanggal_pelaksanaan_kegiatan' => $eventQ1Unfinished->id,
        'tanggal_mulai' => '2026-08-15',
        'tanggal_selesai' => '2026-08-16',
    ]);

    // 3. Event di Q1 (2026-08-10) tapi perencanaannya SUDAH selesai (linimasa planning selesai & proposal approved)
    $eventQ1Finished = \App\Models\TanggalPelaksanaanKegiatan::create([
        'id' => 103,
        'nama_kegiatan' => 'Event Q1 Sudah Selesai',
        'tanggal_mulai_kegiatan' => '2026-08-10',
        'tanggal_selesai_kegiatan' => '2026-08-11',
    ]);
    \App\Models\TanggalFrekuensiPelaksanaanProject::create([
        'id' => 203,
        'id_tanggal_pelaksanaan_kegiatan' => $eventQ1Finished->id,
        'tanggal_mulai' => '2026-08-10',
        'tanggal_selesai' => '2026-08-11',
    ]);
    \App\Models\LinimasaProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventQ1Finished->id,
        'input_phase' => 'Planning',
        'aktual_selesai' => '2026-08-11',
    ]);
    \App\Models\ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventQ1Finished->id,
        'status_approved' => \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    // 4. Event yang status kuartalnya BELUM diatur (tanggal null)
    \App\Models\TanggalPelaksanaanKegiatan::create([
        'id' => 104,
        'nama_kegiatan' => 'Event Belum Diatur',
        'tanggal_mulai_kegiatan' => null,
        'tanggal_selesai_kegiatan' => null,
    ]);

    // 5. Event di masa depan Q3 (2027-02-10)
    $eventQ3 = \App\Models\TanggalPelaksanaanKegiatan::create([
        'id' => 105,
        'nama_kegiatan' => 'Event Q3 Masa Depan',
        'tanggal_mulai_kegiatan' => '2027-02-10',
        'tanggal_selesai_kegiatan' => '2027-02-11',
    ]);
    \App\Models\TanggalFrekuensiPelaksanaanProject::create([
        'id' => 205,
        'id_tanggal_pelaksanaan_kegiatan' => $eventQ3->id,
        'tanggal_mulai' => '2027-02-10',
        'tanggal_selesai' => '2027-02-11',
    ]);
}

test('QuartalSelectFilter on TanggalPelaksanaanKegiatan includes Q2 event, unfinished Q1 event, and unset quartal event', function () {
    setupKegiatanFixtures();

    // Jalankan filter kuartal dengan memilih Q2 (id: 2)
    $filter = \App\Filament\Filters\QuartalSelectFilter::make()
        ->forRelationship('tanggalFrekuensiPelaksanaanProject');

    $query = \App\Models\TanggalPelaksanaanKegiatan::query();
    $filter->apply($query, ['value' => 2]);

    $results = $query->pluck('id')->all();

    // Event Q2 harus muncul
    expect($results)->toContain(101);

    // Event Q1 belum selesai harus muncul (carryover)
    expect($results)->toContain(102);

    // Event belum diatur harus muncul
    expect($results)->toContain(104);

    // Event Q1 yang sudah selesai TIDAK boleh muncul
    expect($results)->not->toContain(103);

    // Event Q3 masa depan TIDAK boleh muncul
    expect($results)->not->toContain(105);
});

test('QuartalSelectFilter strict mode excludes unfinished previous quarter and unset quartal events', function () {
    setupKegiatanFixtures();

    // Jalankan filter kuartal dengan strict mode untuk Q2
    $filter = \App\Filament\Filters\QuartalSelectFilter::make()
        ->forRelationship('tanggalFrekuensiPelaksanaanProject')
        ->strict();

    $query = \App\Models\TanggalPelaksanaanKegiatan::query();
    $filter->apply($query, ['value' => 2]);

    $results = $query->pluck('id')->all();

    // Hanya Event Q2 yang muncul
    expect($results)->toEqual([101]);
});

test('QuartalSelectFilter on TanggalFrekuensiPelaksanaanProject handles carryover of unfinished previous quarter and unset dates', function () {
    \App\Models\TanggalFrekuensiPelaksanaanProject::truncate();

    // Freq 1: di Q2
    $fQ2 = \App\Models\TanggalFrekuensiPelaksanaanProject::create([
        'id' => 1,
        'tanggal_mulai' => '2026-11-01',
        'tanggal_selesai' => '2026-11-02',
        'status_perencanaan' => null,
    ]);

    // Freq 2: di Q1 belum diapprove
    $fQ1Unfinished = \App\Models\TanggalFrekuensiPelaksanaanProject::create([
        'id' => 2,
        'tanggal_mulai' => '2026-08-01',
        'tanggal_selesai' => '2026-08-02',
        'status_perencanaan' => \App\Enums\StatusPerencanaan::SUBMITTED->value,
    ]);

    // Freq 3: di Q1 sudah diapprove
    $fQ1Approved = \App\Models\TanggalFrekuensiPelaksanaanProject::create([
        'id' => 3,
        'tanggal_mulai' => '2026-08-01',
        'tanggal_selesai' => '2026-08-02',
        'status_perencanaan' => \App\Enums\StatusPerencanaan::APPROVED->value,
    ]);

    // Freq 4: tanggal null
    $fNull = \App\Models\TanggalFrekuensiPelaksanaanProject::create([
        'id' => 4,
        'tanggal_mulai' => null,
        'tanggal_selesai' => null,
        'status_perencanaan' => null,
    ]);

    $filter = \App\Filament\Filters\QuartalSelectFilter::make();
    $query = \App\Models\TanggalFrekuensiPelaksanaanProject::query();
    $filter->apply($query, ['value' => 2]);

    $results = $query->pluck('id')->all();

    expect($results)->toContain(1)
        ->and($results)->toContain(2)
        ->and($results)->toContain(4)
        ->and($results)->not->toContain(3);
});

test('QuartalSelectFilter on ProgramKerja includes project with active, unfinished, or unset quartal events', function () {
    \App\Models\ProgramKerja::truncate();
    \App\Models\TanggalPelaksanaanKegiatan::truncate();

    \App\Models\ProgramKerja::withoutEvents(function () {
        // Proker 1: punya event di Q2
        $pk1 = \App\Models\ProgramKerja::create(['id' => 1, 'nama_program_kerja' => 'Proker Q2']);
        \App\Models\TanggalPelaksanaanKegiatan::create([
            'id' => 1,
            'id_program_kerja' => $pk1->id,
            'tanggal_mulai_kegiatan' => '2026-10-10',
        ]);

        // Proker 2: punya event di Q1 belum selesai
        $pk2 = \App\Models\ProgramKerja::create(['id' => 2, 'nama_program_kerja' => 'Proker Q1 Pending']);
        \App\Models\TanggalPelaksanaanKegiatan::create([
            'id' => 2,
            'id_program_kerja' => $pk2->id,
            'tanggal_mulai_kegiatan' => '2026-08-10',
        ]);

        // Proker 3: punya event di Q1 dan SUDAH selesai (linimasa & proposal approved)
        $pk3 = \App\Models\ProgramKerja::create(['id' => 3, 'nama_program_kerja' => 'Proker Q1 Selesai']);
        $ev3 = \App\Models\TanggalPelaksanaanKegiatan::create([
            'id' => 3,
            'id_program_kerja' => $pk3->id,
            'tanggal_mulai_kegiatan' => '2026-08-10',
        ]);
        \App\Models\LinimasaProgramKerja::create([
            'id_tanggal_pelaksanaan_kegiatan' => $ev3->id,
            'input_phase' => 'Planning',
            'aktual_selesai' => '2026-08-11',
        ]);
        \App\Models\ApprovalProposal::create([
            'id_tanggal_pelaksanaan_kegiatan' => $ev3->id,
            'status_approved' => \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE->value,
        ]);

        // Proker 4: belum punya event (unset)
        \App\Models\ProgramKerja::create(['id' => 4, 'nama_program_kerja' => 'Proker Kosong']);
    });

    $filter = \App\Filament\Filters\QuartalSelectFilter::make()
        ->forRelationship('tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject');

    $query = \App\Models\ProgramKerja::query();
    $filter->apply($query, ['value' => 2]);

    $results = $query->pluck('id')->all();

    expect($results)->toContain(1)
        ->and($results)->toContain(2)
        ->and($results)->toContain(4)
        ->and($results)->not->toContain(3);
});

test('unset quartal and carryover are strictly scoped to active tahun pelajaran', function () {
    \App\Models\TahunPelajaran::truncate();
    $tpActive = \App\Models\TahunPelajaran::create(['id' => 10, 'tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $tpInactive = \App\Models\TahunPelajaran::create(['id' => 20, 'tahun_pelajaran' => '2025/2026', 'is_active' => false]);

    \Illuminate\Database\Eloquent\Model::withoutEvents(function () use ($tpActive, $tpInactive) {
        // Proker A: Tahun Pelajaran Aktif (id=10), belum ada event (Quartal Belum Diatur)
        $prokerA = \App\Models\ProgramKerja::create([
            'id' => 101,
            'id_tahun_pelajaran' => $tpActive->id,
            'nama_program_kerja' => 'Proker TP Aktif Tanpa Event',
        ]);

        // Proker B: Tahun Pelajaran Lain/Lama (id=20), belum ada event (Quartal Belum Diatur)
        $prokerB = \App\Models\ProgramKerja::create([
            'id' => 102,
            'id_tahun_pelajaran' => $tpInactive->id,
            'nama_program_kerja' => 'Proker TP Lama Tanpa Event',
        ]);

        // Event A: Tahun Pelajaran Aktif, tanggal_mulai_kegiatan = null (Quartal Belum Diatur)
        $prokerC = \App\Models\ProgramKerja::create([
            'id' => 103,
            'id_tahun_pelajaran' => $tpActive->id,
            'nama_program_kerja' => 'Proker TP Aktif Event Unset',
        ]);
        \App\Models\TanggalPelaksanaanKegiatan::create([
            'id' => 201,
            'id_program_kerja' => $prokerC->id,
            'tanggal_mulai_kegiatan' => null,
        ]);

        // Event B: Tahun Pelajaran Lama, tanggal_mulai_kegiatan = null (Quartal Belum Diatur)
        $prokerD = \App\Models\ProgramKerja::create([
            'id' => 104,
            'id_tahun_pelajaran' => $tpInactive->id,
            'nama_program_kerja' => 'Proker TP Lama Event Unset',
        ]);
        \App\Models\TanggalPelaksanaanKegiatan::create([
            'id' => 202,
            'id_program_kerja' => $prokerD->id,
            'tanggal_mulai_kegiatan' => null,
        ]);
    });

    $filter = \App\Filament\Filters\QuartalSelectFilter::make()
        ->forRelationship('tanggalPelaksanaanKegiatan');

    // 1. Query ProgramKerja
    $queryProker = \App\Models\ProgramKerja::query();
    $filter->apply($queryProker, ['value' => 2]);
    $prokerResults = $queryProker->pluck('id')->all();

    // Harus hanya memuat Proker dari Tahun Pelajaran Aktif
    expect($prokerResults)->toContain(101)
        ->and($prokerResults)->toContain(103)
        ->and($prokerResults)->not->toContain(102)
        ->and($prokerResults)->not->toContain(104);

    // 2. Query TanggalPelaksanaanKegiatan
    $queryEvent = \App\Models\TanggalPelaksanaanKegiatan::query();
    $filter->apply($queryEvent, ['value' => 2]);
    $eventResults = $queryEvent->pluck('id')->all();

    // Harus hanya memuat Event dari Tahun Pelajaran Aktif
    expect($eventResults)->toContain(201)
        ->and($eventResults)->not->toContain(202);
});


