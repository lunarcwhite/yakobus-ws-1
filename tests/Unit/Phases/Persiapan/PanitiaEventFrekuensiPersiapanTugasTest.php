<?php

use App\Models\PanitiaEventFrekuensi;
use App\Models\PanitiaEventFrekuensiPersiapan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    if (!Schema::hasTable('panitia_event_frekuensis')) {
        Schema::create('panitia_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_peran_panitia')->nullable();
            $table->text('tugas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('panitia_event_frekuensi_persiapans')) {
        Schema::create('panitia_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_original')->nullable();
            $table->unsignedBigInteger('id_peran_panitia')->nullable();
            $table->text('tugas')->nullable();
            $table->timestamps();
        });
    }
});

test('panitia event frekuensi persiapan can store long and multi-line tugas exceeding 255 characters', function () {
    $multilineTugas = "1. Membentuk kepanitiaan kegiatan live in\n"
        . "2. Bersama sekretaris membuat proposal kegiatan\n"
        . "3. Mengadakan rapat koordinasi kegiatan\n"
        . "4. Membuat penjabaran tugas kepanitiaan kegiatan\n"
        . "5. Melaksanakan tugas-tugas pada saat pelaksanaan kegiatan\n"
        . "6. Membuat laporan pertanggungjawaban kegiatan kepada kepala sekolah";

    expect(strlen($multilineTugas))->toBeGreaterThan(255);

    // Simulate original planning panitia record
    $planningPanitia = PanitiaEventFrekuensi::withoutEvents(function () use ($multilineTugas) {
        return PanitiaEventFrekuensi::create([
            'id_tgl_frekuensi' => 37518,
            'id_peran_panitia' => 2,
            'tugas' => $multilineTugas,
        ]);
    });

    // Simulate synchronization into panitia_event_frekuensi_persiapans
    $persiapan = PanitiaEventFrekuensiPersiapan::withoutEvents(function () use ($planningPanitia, $multilineTugas) {
        return PanitiaEventFrekuensiPersiapan::create([
            'id_tgl_frekuensi' => 37518,
            'id_original' => $planningPanitia->id,
            'id_peran_panitia' => 2,
            'tugas' => $multilineTugas,
        ]);
    });

    expect($persiapan->tugas)->toBe($multilineTugas);

    $fresh = PanitiaEventFrekuensiPersiapan::withoutEvents(function () use ($persiapan) {
        return PanitiaEventFrekuensiPersiapan::find($persiapan->id);
    });

    expect($fresh->tugas)->toBe($multilineTugas);
    expect($fresh->id_original)->toBe($planningPanitia->id);
    expect($fresh->id_peran_panitia)->toBe(2);
});
