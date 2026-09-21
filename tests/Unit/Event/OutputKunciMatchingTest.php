<?php

use App\Models\KegiatanOutputKunci;
use App\Models\OutputKunciFrekuensiKegiatan;
use App\Models\OutputOutcome;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Event\OutputKunciHelper;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    \Illuminate\Database\Eloquent\Model::unguard();

    Schema::create('output_outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_outcome')->nullable();
        $table->string('target')->nullable();
        $table->text('output_outcome')->nullable();
        $table->text('keterangan')->nullable();
        $table->timestamps();
    });

    Schema::create('kegiatan_output_kuncis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->unsignedBigInteger('id_output_outcome')->nullable();
        $table->string('target')->nullable();
        $table->text('output_kunci')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->timestamps();
    });

    Schema::create('output_kunci_frekuensi_kegiatans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->unsignedBigInteger('id_output_outcome')->nullable();
        $table->string('target')->nullable();
        $table->text('output_kunci')->nullable();
        $table->string('attachment')->nullable();
        $table->string('aktual')->nullable();
        $table->timestamps();
    });
});

test('isMatch returns true when id_output_outcome matches between actual and target', function () {
    $actual = new OutputKunciFrekuensiKegiatan([
        'id_output_outcome' => 42,
        'target' => 'Custom text that differs completely',
        'output_kunci' => 'Renamed output',
    ]);

    $target = new KegiatanOutputKunci([
        'id_output_outcome' => 42,
    ]);
    $target->setRelation('outputOutcome', new OutputOutcome([
        'id' => 42,
        'target' => 'Original target',
        'output_outcome' => 'Original outcome',
    ]));

    expect(OutputKunciHelper::isMatch($actual, $target))->toBeTrue();
});

test('isMatch returns true when string targets and output_kunci match exactly', function () {
    $actual = new OutputKunciFrekuensiKegiatan([
        'id_output_outcome' => null,
        'target' => '1',
        'output_kunci' => 'Dokumen rencana kegiatan',
    ]);

    $target = new KegiatanOutputKunci([
        'id_output_outcome' => 99,
    ]);
    $target->setRelation('outputOutcome', new OutputOutcome([
        'id' => 99,
        'target' => '1',
        'output_outcome' => 'Dokumen rencana kegiatan',
    ]));

    expect(OutputKunciHelper::isMatch($actual, $target))->toBeTrue();
});

test('isMatch handles user scenario: Gambar 1 vs Gambar 2 reworded output kunci', function () {
    // Row 1: Gambar 1 vs Gambar 2
    // Gambar 1: Output kunci = "Dokumen rencana kegiatan perayaan Hari Besar/Nasional (jadwal, tema, peserta, dan format kegiatan).", Target = "1"
    $actual1 = new OutputKunciFrekuensiKegiatan([
        'id_output_outcome' => null,
        'target' => '1',
        'output_kunci' => 'Dokumen rencana kegiatan perayaan Hari Besar/Nasional (jadwal, tema, peserta, dan format kegiatan).',
    ]);

    // Gambar 2: Target = "Rencana kegiatan perayaan Hari Besar/Nasional (jadwal, tema, peserta, dan format kegiatan).", Satuan = "1 Dokumen"
    $target1 = new KegiatanOutputKunci([
        'id_output_outcome' => 101,
    ]);
    $target1->setRelation('outputOutcome', new OutputOutcome([
        'id' => 101,
        'target' => 'Rencana kegiatan perayaan Hari Besar/Nasional (jadwal, tema, peserta, dan format kegiatan).',
        'output_outcome' => '1 Dokumen',
    ]));

    expect(OutputKunciHelper::isMatch($actual1, $target1))->toBeTrue();

    // Row 2: Gambar 1 vs Gambar 2
    // Gambar 1: Output kunci = "Berkas daftar hadir peserta", Target = "1"
    $actual2 = new OutputKunciFrekuensiKegiatan([
        'id_output_outcome' => null,
        'target' => '1',
        'output_kunci' => 'Berkas daftar hadir peserta',
    ]);

    // Gambar 2: Target = "Daftar hadir peserta", Satuan = "1 Berkas"
    $target2 = new KegiatanOutputKunci([
        'id_output_outcome' => 102,
    ]);
    $target2->setRelation('outputOutcome', new OutputOutcome([
        'id' => 102,
        'target' => 'Daftar hadir peserta',
        'output_outcome' => '1 Berkas',
    ]));

    expect(OutputKunciHelper::isMatch($actual2, $target2))->toBeTrue();
});

test('isMatch returns false when outputs are genuinely different', function () {
    $actual = new OutputKunciFrekuensiKegiatan([
        'id_output_outcome' => null,
        'target' => '1',
        'output_kunci' => 'Berkas daftar hadir peserta',
    ]);

    $target = new KegiatanOutputKunci([
        'id_output_outcome' => 200,
    ]);
    $target->setRelation('outputOutcome', new OutputOutcome([
        'id' => 200,
        'target' => 'Laporan keuangan audit eksternal kantor',
        'output_outcome' => '1 Dokumen',
    ]));

    expect(OutputKunciHelper::isMatch($actual, $target))->toBeFalse();
});

test('hasDiscrepancy detects differences when item count differs', function () {
    $oo1 = OutputOutcome::withoutEvents(fn() => OutputOutcome::create(['target' => '1', 'output_outcome' => 'Item 1']));
    $oo2 = OutputOutcome::withoutEvents(fn() => OutputOutcome::create(['target' => '1', 'output_outcome' => 'Item 2']));

    KegiatanOutputKunci::withoutEvents(fn() => KegiatanOutputKunci::create(['id_tgl_event' => 50, 'id_output_outcome' => $oo1->id]));
    KegiatanOutputKunci::withoutEvents(fn() => KegiatanOutputKunci::create(['id_tgl_event' => 50, 'id_output_outcome' => $oo2->id]));

    $record = TanggalFrekuensiPelaksanaanProject::withoutEvents(fn() => TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => 50,
    ]));

    // Only 1 actual created in database -> count is 1 vs 2 targets
    OutputKunciFrekuensiKegiatan::withoutEvents(fn() => OutputKunciFrekuensiKegiatan::create([
        'id_tgl_frekuensi' => $record->id,
        'id_output_outcome' => $oo1->id,
        'target' => '1',
        'output_kunci' => 'Item 1',
    ]));

    $record->load('outputKunciFrekuensiKegiatan');

    expect(OutputKunciHelper::hasDiscrepancy($record))->toBeTrue();
});

test('hasDiscrepancy returns false when all reworded items match properly', function () {
    $oo1 = OutputOutcome::withoutEvents(fn() => OutputOutcome::create([
        'target' => 'Rencana kegiatan perayaan Hari Besar/Nasional (jadwal, tema, peserta, dan format kegiatan).',
        'output_outcome' => '1 Dokumen',
    ]));
    $oo2 = OutputOutcome::withoutEvents(fn() => OutputOutcome::create([
        'target' => 'Daftar hadir peserta',
        'output_outcome' => '1 Berkas',
    ]));

    KegiatanOutputKunci::withoutEvents(fn() => KegiatanOutputKunci::create(['id_tgl_event' => 77, 'id_output_outcome' => $oo1->id]));
    KegiatanOutputKunci::withoutEvents(fn() => KegiatanOutputKunci::create(['id_tgl_event' => 77, 'id_output_outcome' => $oo2->id]));

    $record = TanggalFrekuensiPelaksanaanProject::withoutEvents(fn() => TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => 77,
    ]));

    // Actual has Gambar 1 format (before re-wording)
    OutputKunciFrekuensiKegiatan::withoutEvents(fn() => OutputKunciFrekuensiKegiatan::create([
        'id_tgl_frekuensi' => $record->id,
        'id_output_outcome' => null,
        'target' => '1',
        'output_kunci' => 'Dokumen rencana kegiatan perayaan Hari Besar/Nasional (jadwal, tema, peserta, dan format kegiatan).',
    ]));
    OutputKunciFrekuensiKegiatan::withoutEvents(fn() => OutputKunciFrekuensiKegiatan::create([
        'id_tgl_frekuensi' => $record->id,
        'id_output_outcome' => null,
        'target' => '1',
        'output_kunci' => 'Berkas daftar hadir peserta',
    ]));

    $record->load('outputKunciFrekuensiKegiatan');

    // Should NOT have discrepancy because both match flexibly!
    expect(OutputKunciHelper::hasDiscrepancy($record))->toBeFalse();
});
