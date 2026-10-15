<?php

namespace Tests\Unit\Event;

use App\Enums\StatusFrekuensi;
use App\Jobs\OccuranceDatesProjectJob;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Event\GenerateOccuranceDatesProject;
use App\Utils\ScheduleConflict\EventFrekuensiConflictChecker;
use App\Utils\ScheduleConflict\Slot;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

class TestableConflictChecker extends EventFrekuensiConflictChecker
{
    public function callGroupSlotsByDate(array $slots): array
    {
        return $this->groupSlotsByDate($slots);
    }

    public function callGetCandidateSlotsForRange(array $groupedSlots, string $startDate, string $endDate): array
    {
        return $this->getCandidateSlotsForRange($groupedSlots, $startDate, $endDate);
    }

    public function callFindConflicts(array $mySlots, array $myJenjangIds, int $excludeEventId, int $priority): array
    {
        return $this->findConflicts($mySlots, $myJenjangIds, $excludeEventId, $priority);
    }
}

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('realisasi_anggarans');
    Schema::dropIfExists('rincian_item_pencairan_anggarans');
    Schema::dropIfExists('pengajuan_pencairan_anggarans');
    Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->date('tanggal_mulai_kegiatan')->nullable();
        $table->date('tanggal_selesai_kegiatan')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->integer('frekuensi')->default(0);
        $table->boolean('pelaksanaan_termasuk_hari_weekend')->default(false);
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('lokasi_kegiatan')->nullable();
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

    Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->decimal('nominal', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
        $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('realisasi_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('pj_holidays');
    Schema::create('pj_holidays', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable();
        $table->date('start_date')->nullable();
        $table->date('end_date')->nullable();
        $table->text('description')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('pj_foundation_days');
    Schema::create('pj_foundation_days', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable();
        $table->date('start_date')->nullable();
        $table->date('end_date')->nullable();
        $table->text('description')->nullable();
        $table->timestamps();
    });
});

test('EventFrekuensiConflictChecker groups slots by date and retrieves only candidates in range', function () {
    $checker = new TestableConflictChecker();

    $slot1 = new Slot(
        startAt: Carbon::parse('2026-01-10 08:00:00'),
        endAt: Carbon::parse('2026-01-10 10:00:00'),
        sourceType: 'event'
    );

    $slot2 = new Slot(
        startAt: Carbon::parse('2026-01-15 09:00:00'),
        endAt: Carbon::parse('2026-01-15 11:00:00'),
        sourceType: 'event'
    );

    $multiDaySlot = new Slot(
        startAt: Carbon::parse('2026-01-20 08:00:00'),
        endAt: Carbon::parse('2026-01-22 17:00:00'),
        sourceType: 'event'
    );

    $slots = [$slot1, $slot2, $multiDaySlot];
    $grouped = $checker->callGroupSlotsByDate($slots);

    expect($grouped)->toHaveKey('2026-01-10');
    expect($grouped)->toHaveKey('2026-01-15');
    expect($grouped)->toHaveKey('2026-01-20');
    expect($grouped)->toHaveKey('2026-01-21');
    expect($grouped)->toHaveKey('2026-01-22');

    // Query for 2026-01-10 -> only slot1 returned
    $candidates10 = $checker->callGetCandidateSlotsForRange($grouped, '2026-01-10', '2026-01-10');
    expect($candidates10)->toHaveCount(1)
        ->and($candidates10[0]->startAt->toDateString())->toBe('2026-01-10');

    // Query for an unrelated date 2026-01-12 -> empty array (skips comparison!)
    $candidates12 = $checker->callGetCandidateSlotsForRange($grouped, '2026-01-12', '2026-01-12');
    expect($candidates12)->toBeEmpty();

    // Query across range 2026-01-21 to 2026-01-21 -> matches multiDaySlot
    $candidates21 = $checker->callGetCandidateSlotsForRange($grouped, '2026-01-21', '2026-01-21');
    expect($candidates21)->toHaveCount(1)
        ->and($candidates21[0]->startAt->toDateString())->toBe('2026-01-20');
});

test('GenerateOccuranceDatesProject generates frequencies and sets employee and lokasi on create', function () {
    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'tanggal_mulai_kegiatan' => '2026-02-02', // Monday
        'tanggal_selesai_kegiatan' => '2026-02-04', // Wednesday
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '10:00:00',
        'frekuensi' => StatusFrekuensi::Harian,
        'pelaksanaan_termasuk_hari_weekend' => false,
        'id_employee' => 42,
        'lokasi_kegiatan' => 'Aula SMP',
    ]);

    $generator = new GenerateOccuranceDatesProject();
    $generator->execute($kegiatan);

    $frequencies = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $kegiatan->id)
        ->orderBy('tanggal_mulai')
        ->get();

    expect($frequencies)->toHaveCount(3);
    foreach ($frequencies as $freq) {
        expect($freq->id_employee)->toBe(42)
            ->and($freq->lokasi_kegiatan)->toBe('Aula SMP')
            ->and($freq->jam_mulai)->toBe('08:00:00')
            ->and($freq->jam_selesai)->toBe('10:00:00');
    }
});

test('GenerateOccuranceDatesProject batch deletes excess frequencies and remaps orphan budget requests', function () {
    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'tanggal_mulai_kegiatan' => '2026-03-01',
        'tanggal_selesai_kegiatan' => '2026-03-05',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '10:00:00',
        'frekuensi' => StatusFrekuensi::Harian,
        'pelaksanaan_termasuk_hari_weekend' => true,
        'id_employee' => 10,
        'lokasi_kegiatan' => 'Lapangan',
    ]);

    $generator = new GenerateOccuranceDatesProject();
    $generator->execute($kegiatan);

    // Initial count is 5 frequencies
    $initialFreqs = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $kegiatan->id)
        ->orderBy('id')
        ->get();
    expect($initialFreqs)->toHaveCount(5);

    $firstFreqId = $initialFreqs[0]->id;
    $excessFreqId = $initialFreqs[4]->id;

    // Create a budget request linked to the 5th frequency
    $budget = PengajuanPencairanAnggaran::create([
        'id_tgl_frekuensi' => $excessFreqId,
        'nominal' => 500000,
    ]);

    // Now downsize the event to 2 days (2026-03-01 to 2026-03-02)
    $kegiatan->update([
        'tanggal_selesai_kegiatan' => '2026-03-02',
    ]);

    $generator->execute($kegiatan);

    // Frequencies should now be 2
    $remainingFreqs = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $kegiatan->id)
        ->orderBy('id')
        ->get();
    expect($remainingFreqs)->toHaveCount(2);

    // Budget request must have been remapped to the first frequency ($firstFreqId)
    $budget->refresh();
    expect($budget->id_tgl_frekuensi)->toBe($firstFreqId);

    // Excess frequency record no longer exists
    expect(TanggalFrekuensiPelaksanaanProject::find($excessFreqId))->toBeNull();
});

test('OccuranceDatesProjectJob has extended timeout and executes generator', function () {
    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'tanggal_mulai_kegiatan' => '2026-04-01',
        'tanggal_selesai_kegiatan' => '2026-04-01',
        'jam_mulai' => '09:00:00',
        'jam_selesai' => '11:00:00',
        'frekuensi' => StatusFrekuensi::Sekali,
        'pelaksanaan_termasuk_hari_weekend' => false,
    ]);

    $job = new OccuranceDatesProjectJob($kegiatan);

    expect($job->timeout)->toBe(180);

    $generator = new GenerateOccuranceDatesProject();
    $job->handle($generator);

    $freqCount = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $kegiatan->id)->count();
    expect($freqCount)->toBe(1);
});

test('EventFrekuensiConflictChecker findConflicts returns empty event conflicts when myJenjangIds is empty', function () {
    $checker = new TestableConflictChecker();

    $slot = new Slot(
        startAt: Carbon::parse('2026-05-01 08:00:00'),
        endAt: Carbon::parse('2026-05-01 10:00:00'),
        sourceType: 'event'
    );

    $conflicts = $checker->callFindConflicts([$slot], [], 999, 1);

    expect($conflicts['event'])->toBeEmpty();
});

