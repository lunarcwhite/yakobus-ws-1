<?php

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusFrekuensi;
use App\Filament\Resources\ProgramKerjas\RelationManagers\RealisasiAnggaranReportRelationManager;
use App\Models\ProgramKerja;
use App\Utils\Budget\LpjBudgetHelper;
use Filament\Tables\Table;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Fixtures\ReadableTableComponent;

// Minimal SQLite schema adapted from migration columns used by the queries
// under test (program/event/frequency/pencairan/diambil/realisasi).
// Fixtures are inserted via query builder so model observers are not part
// of this calculation test.
beforeEach(function () {
    if (! Schema::hasTable('program_kerja')) {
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

    if (! Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->tinyInteger('frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('jenis_pencairan_anggaran')->nullable();
            $table->double('total_pencairan')->default(0);
            $table->integer('status_approval')->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('pengajuan_anggaran_diambil')) {
        Schema::create('pengajuan_anggaran_diambil', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_anggaran_yang_diambil')->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('realisasi_anggarans')) {
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->double('total')->default(0);
            $table->timestamps();
        });
    }
});

function projectReportFixtureInsertPencairan(int $eventId, ?int $freqId, string $jenis, float $total, ?float $diambil = null): void
{
    $pencairanId = DB::table('pengajuan_pencairan_anggarans')->insertGetId([
        'id_tanggal_pelaksanaan_kegiatan' => $eventId,
        'id_tgl_frekuensi' => $freqId,
        'jenis_pencairan_anggaran' => $jenis,
        'total_pencairan' => $total,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
    ]);

    if ($diambil !== null) {
        DB::table('pengajuan_anggaran_diambil')->insert([
            'id_pengajuan_pencairan_anggaran' => $pencairanId,
            'jumlah_anggaran_yang_diambil' => $diambil,
        ]);
    }
}

it('counts single-tanggal parent budget once in project report summarizer', function () {
    $programId = DB::table('program_kerja')->insertGetId(['nama_program_kerja' => 'Service Learning: Yakobian Camp']);

    $makeEvent = function (string $name, int $freqRows) use ($programId) {
        $eventId = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
            'id_program_kerja' => $programId,
            'nama_kegiatan' => $name,
            'frekuensi' => StatusFrekuensi::Harian->value,
        ]);
        $freqIds = [];
        for ($i = 0; $i < $freqRows; $i++) {
            $freqIds[] = DB::table('tanggal_frekuensi_pelaksanaan_projects')->insertGetId([
                'id_tanggal_pelaksanaan_kegiatan' => $eventId,
            ]);
        }

        return [$eventId, $freqIds];
    };

    [, $freq65] = $makeEvent('Sosialisasi', 1);
    [$event66, $freq66] = $makeEvent('Pra-Kegiatan', 1);
    [$event68, $freq68] = $makeEvent('Pelaksanaan', 4);

    projectReportFixtureInsertPencairan($event66, $freq66[0], 'Cash', 2_374_000, 2_374_000);
    projectReportFixtureInsertPencairan($event68, $freq68[0], 'Transfer Langsung', 91_685_000);
    projectReportFixtureInsertPencairan($event68, $freq68[0], 'Cash', 15_000_000, 10_434_000);

    DB::table('realisasi_anggarans')->insert([
        'id_tgl_frekuensi' => $freq68[0],
        'total' => 91_685_000,
    ]);

    $program = ProgramKerja::findOrFail($programId);
    $manager = new RealisasiAnggaranReportRelationManager;
    $manager->ownerRecord = $program;
    $table = $manager->table(Table::make(new ReadableTableComponent));

    $summarizer = $table->getColumn('total')->getSummarizers()[0];
    $using = new ReflectionProperty($summarizer, 'using');
    $using->setAccessible(true);
    $html = (string) $using->getValue($summarizer)();

    expect($html)
        ->toContain('Rp 104.493.000')
        ->toContain('Rp 91.685.000')
        ->toContain('Rp 12.808.000')
        ->not->toContain('410.850.000');
});

it('counts multi-tanggal periods separately for program total', function () {
    $programId = DB::table('program_kerja')->insertGetId(['nama_program_kerja' => 'Program Kuartal']);
    $eventId = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
        'id_program_kerja' => $programId,
        'nama_kegiatan' => 'Kegiatan Kuartal',
        'frekuensi' => StatusFrekuensi::Kuartal->value,
    ]);
    $freq1 = DB::table('tanggal_frekuensi_pelaksanaan_projects')->insertGetId(['id_tanggal_pelaksanaan_kegiatan' => $eventId]);
    $freq2 = DB::table('tanggal_frekuensi_pelaksanaan_projects')->insertGetId(['id_tanggal_pelaksanaan_kegiatan' => $eventId]);

    projectReportFixtureInsertPencairan($eventId, $freq1, 'Transfer PIC', 1_000_000);
    projectReportFixtureInsertPencairan($eventId, $freq2, 'Transfer PIC', 2_000_000);

    expect(LpjBudgetHelper::calculateTotalAnggaranProgramKerja(ProgramKerja::findOrFail($programId)))->toBe(3_000_000.0);
});

it('keeps null-frekuensi parent counted per frequency like getBudgetFilter', function () {
    $programId = DB::table('program_kerja')->insertGetId(['nama_program_kerja' => 'Program Tanpa Frekuensi']);
    $eventId = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
        'id_program_kerja' => $programId,
        'nama_kegiatan' => 'Kegiatan Lama',
        'frekuensi' => null,
    ]);
    $freq1 = DB::table('tanggal_frekuensi_pelaksanaan_projects')->insertGetId(['id_tanggal_pelaksanaan_kegiatan' => $eventId]);
    $freq2 = DB::table('tanggal_frekuensi_pelaksanaan_projects')->insertGetId(['id_tanggal_pelaksanaan_kegiatan' => $eventId]);

    projectReportFixtureInsertPencairan($eventId, $freq1, 'Transfer Langsung', 500_000);
    projectReportFixtureInsertPencairan($eventId, $freq2, 'Transfer Langsung', 700_000);

    expect(LpjBudgetHelper::calculateTotalAnggaranProgramKerja(ProgramKerja::findOrFail($programId)))->toBe(1_200_000.0);
});
