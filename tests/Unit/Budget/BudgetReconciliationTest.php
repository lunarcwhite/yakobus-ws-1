<?php

use App\Utils\Budget\BudgetReconciliation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->boolean('status_approved')->default(0);
    });
    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
    });
    Schema::create('program_kerja_investasis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
    });
    Schema::create('sumber_danas', function (Blueprint $table) {
        $table->id();
        $table->string('sumber_dana');
        $table->string('slug')->nullable();
    });
    DB::table('tanggal_pelaksanaan_kegiatan')->insert([
        ['id' => 1, 'id_program_kerja' => 10], ['id' => 2, 'id_program_kerja' => 20],
    ]);
    // Duplicate category links must not multiply the financial amount.
    DB::table('program_kerja_investasis')->insert([['id_program_kerja' => 20], ['id_program_kerja' => 20]]);
    DB::table('sumber_danas')->insert([
        ['id' => 1, 'sumber_dana' => 'SPP', 'slug' => 'spp'],
        ['id' => 2, 'sumber_dana' => 'BOS', 'slug' => 'bos'],
        ['id' => 3, 'sumber_dana' => 'Donasi', 'slug' => 'donasi'],
    ]);
    DB::table('approval_proposal')->insert([
        ['id_tanggal_pelaksanaan_kegiatan' => 1, 'status_approved' => 1],
        ['id_tanggal_pelaksanaan_kegiatan' => 1, 'status_approved' => 1],
        ['id_tanggal_pelaksanaan_kegiatan' => 2, 'status_approved' => 0],
    ]);
});

it('counts BOS investment once and includes every non-BOS source in SPP', function () {
    $rows = collect([
        ['event_id' => 1, 'source_id' => 1, 'desain' => 100.25, 'perencanaan' => 110.25],
        ['event_id' => 1, 'source_id' => 2, 'desain' => 200.0, 'perencanaan' => 220.0],
        ['event_id' => 2, 'source_id' => 3, 'desain' => 300.0, 'perencanaan' => 330.0],
        ['event_id' => 2, 'source_id' => 2, 'desain' => 400.0, 'perencanaan' => 440.0],
        ['event_id' => 2, 'source_id' => null, 'desain' => 10.0, 'perencanaan' => 11.0],
        ['event_id' => null, 'desain' => 0.0, 'perencanaan' => 0.0, 'persiapan' => 999],
    ]);
    $summary = BudgetReconciliation::fromLines($rows);
    expect($summary['design'])->toBe([
        'non_investasi' => ['spp' => 100.25, 'bos' => 200.0],
        'investasi' => ['spp' => 310.0, 'bos' => 400.0], 'total' => 1010.25, 'display_rounding' => 0.0,
    ])->and($summary['planning']['total'])->toBe(1111.25)
        ->and($summary['approved_planning']['total'])->toBe(330.25)
        ->and($summary['approved_planning']['investasi'])->toBe(['spp' => 0.0, 'bos' => 0.0]);
});

it('rejects missing financial provenance rather than attributing it to a different event', function () {
    BudgetReconciliation::fromLines(collect([['event_id' => 999, 'source_id' => 1, 'desain' => 1, 'perencanaan' => 0]]));
})->throws(DomainException::class);
