<?php

use App\Models\Kelas;
use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanEfektifKelas;
use App\Utils\Penjadwalan\PenjadwalanEfektifHelper;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

uses(Tests\TestCase::class);

beforeEach(function () {
    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kelas')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('penjadwalan_efektif')) {
        Schema::create('penjadwalan_efektif', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('penjadwalan_efektif_kelas')) {
        Schema::create('penjadwalan_efektif_kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_penjadwalan_efektif')->nullable();
            $table->unsignedBigInteger('id_penjadwalan_kelas')->nullable();
            $table->integer('status')->default(1);
            $table->time('jam_efektif_mulai_pembelajaran')->nullable();
            $table->time('jam_efektif_selesai_pembelajaran')->nullable();
            $table->timestamps();
        });
    }
});

test('it correctly determines if an event is inside effective hours', function () {
    $kelas = Kelas::withoutEvents(fn() => Kelas::create([
        'id' => 10,
        'nama_kelas' => 'Kelas 10',
        'id_jenjang' => 1,
    ]));

    $penjadwalanEfektif = PenjadwalanEfektif::withoutEvents(fn() => PenjadwalanEfektif::create([
        'id_kelas' => 10,
        'tanggal_mulai' => '2026-06-19',
        'tanggal_selesai' => '2026-06-19',
    ]));

    PenjadwalanEfektifKelas::withoutEvents(fn() => PenjadwalanEfektifKelas::create([
        'id_penjadwalan_efektif' => $penjadwalanEfektif->id,
        'status' => 1,
        'jam_efektif_mulai_pembelajaran' => '07:30:00',
        'jam_efektif_selesai_pembelajaran' => '12:00:00',
    ]));

    // Initialize the Helper
    $helper = new PenjadwalanEfektifHelper(['2026-06-19'], null, 10);

    // Test cases:
    // Case 1: Event inside effective hours (08:00 - 09:00 is inside 07:30 - 12:00)
    $inside = $helper->isInsideEffective('2026-06-19', '08:00:00', '09:00:00', [1]);
    expect($inside)->toBeTrue();

    // Case 2: Event outside effective hours (06:00 - 07:00 is outside 07:30 - 12:00)
    $outside = $helper->isInsideEffective('2026-06-19', '06:00:00', '07:00:00', [1]);
    expect($outside)->toBeFalse();

    // Case 3: Event overlapping (07:00 - 08:00 overlaps 07:30 - 12:00)
    $overlap = $helper->isInsideEffective('2026-06-19', '07:00:00', '08:00:00', [1]);
    expect($overlap)->toBeTrue();
});
