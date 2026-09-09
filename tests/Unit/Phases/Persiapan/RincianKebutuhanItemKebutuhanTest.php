<?php

use App\Models\KebutuhanEventFrekuensiPersiapan;
use App\Models\RincianKebutuhanEventFrekuensiPersiapan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    if (!Schema::hasTable('kebutuhan_event_frekuensi_persiapans')) {
        Schema::create('kebutuhan_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('penyedia_kebutuhan')->nullable();
            $table->date('tanggal_mulai_dibutuhkan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_kebutuhan_event_frekuensi_persiapans')) {
        Schema::create('rincian_kebutuhan_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_kebutuhan_event_persiapan')->nullable();
            $table->text('item_kebutuhan')->nullable();
            $table->integer('jumlah')->default(0);
            $table->integer('durasi')->default(0);
            $table->boolean('status_kesiapan')->default(0);
            $table->timestamps();
        });
    }
});

test('rincian kebutuhan event frekuensi persiapan can store long and multi-line item_kebutuhan exceeding 255 characters', function () {
    $multilineItem = "Booth Partisi Kayu\n"
        . "Cabinet Kayu\n"
        . "Meja Registrasi Peserta Utama\n"
        . "Kursi Lipat Tamu VIP\n"
        . "Sound System Portable 200W dan Wireless Microphone\n"
        . "Kabel Roll Ekstensi 20 Meter High Grade\n"
        . "Banner Backdrop Dimensi 4x3 Meter Finishing Mata Ayam\n"
        . "Standing X-Banner Petunjuk Arah Lokasi Kegiatan";

    expect(strlen($multilineItem))->toBeGreaterThan(255);

    $penyedia = KebutuhanEventFrekuensiPersiapan::withoutEvents(function () {
        return KebutuhanEventFrekuensiPersiapan::create([
            'id_tgl_frekuensi' => 98,
            'penyedia_kebutuhan' => 'Vendor Sarpras',
            'tanggal_mulai_dibutuhkan' => '2026-09-14',
        ]);
    });

    $rincian = RincianKebutuhanEventFrekuensiPersiapan::withoutEvents(function () use ($penyedia, $multilineItem) {
        return RincianKebutuhanEventFrekuensiPersiapan::create([
            'id_kebutuhan_event_persiapan' => $penyedia->id,
            'jumlah' => 1,
            'durasi' => 12,
            'item_kebutuhan' => $multilineItem,
            'status_kesiapan' => 0,
        ]);
    });

    expect($rincian->item_kebutuhan)->toBe($multilineItem);

    $fresh = RincianKebutuhanEventFrekuensiPersiapan::withoutEvents(function () use ($rincian) {
        return RincianKebutuhanEventFrekuensiPersiapan::find($rincian->id);
    });

    expect($fresh->item_kebutuhan)->toBe($multilineItem);
    expect($fresh->jumlah)->toBe(1);
    expect($fresh->durasi)->toBe(12);
});
