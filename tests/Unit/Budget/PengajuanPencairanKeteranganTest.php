<?php

use App\Models\PengajuanPencairanAnggaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    if (!Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_group_cek')->nullable();
            $table->string('jenis_pencairan_anggaran')->default('Cash');
            $table->decimal('total_pencairan', 15, 2)->default(0);
            $table->integer('status_approval')->default(0);
            $table->date('tanggal_dibutuhkan')->nullable();
            $table->text('keterangan_kebutuhan_anggaran')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_item_pencairan_anggarans')) {
        Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('realisasi_anggarans')) {
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->timestamps();
        });
    }
});

test('pengajuan pencairan can store long text in keterangan_kebutuhan_anggaran exceeding 255 characters', function () {
    $longText = 'Anggaran dengan nominal Rp. 3.600.000,00 untuk kebutuhan: ' . str_repeat('Rincian perlengkapan operasional dan kebutuhan konsumsi acara pendalaman materi pekan ini. ', 10);

    expect(strlen($longText))->toBeGreaterThan(255);

    $pencairan = PengajuanPencairanAnggaran::withoutEvents(function () use ($longText) {
        return PengajuanPencairanAnggaran::create([
            'id_tanggal_pelaksanaan_kegiatan' => 1,
            'id_tgl_frekuensi' => 31581,
            'tanggal_dibutuhkan' => '2026-09-14',
            'jenis_pencairan_anggaran' => 'Transfer Langsung',
            'keterangan_kebutuhan_anggaran' => $longText,
            'total_pencairan' => 3600000,
        ]);
    });

    expect($pencairan->keterangan_kebutuhan_anggaran)->toBe($longText);

    $fresh = PengajuanPencairanAnggaran::withoutEvents(function () use ($pencairan) {
        return PengajuanPencairanAnggaran::find($pencairan->id);
    });

    expect($fresh->keterangan_kebutuhan_anggaran)->toBe($longText);
});

test('saving or submitting PengajuanPencairanAnggaran does not throw unknown column _workingDaysCount error', function () {
    $pencairan = PengajuanPencairanAnggaran::withoutEvents(function () {
        return PengajuanPencairanAnggaran::create([
            'id_tanggal_pelaksanaan_kegiatan' => 1,
            'id_tgl_frekuensi' => 31581,
            'tanggal_dibutuhkan' => '2026-09-14',
            'jenis_pencairan_anggaran' => 'Transfer Langsung',
            'keterangan_kebutuhan_anggaran' => 'Test',
            'total_pencairan' => 100000,
        ]);
    });

    // Simulate memoization assignment in RelationManager
    $pencairan->_workingDaysCount = 4;

    expect($pencairan->getAttributes())->not->toHaveKey('_workingDaysCount');
    expect($pencairan->getDirty())->not->toHaveKey('_workingDaysCount');
    expect($pencairan->_workingDaysCount)->toBe(4);

    // Simulate submit action: update submitted_at and status_approval
    $pencairan->update([
        'submitted_at' => now(),
        'status_approval' => \App\Enums\StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE,
    ]);

    $fresh = $pencairan->fresh();
    expect($fresh->status_approval)->toBe(\App\Enums\StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE);
    expect($fresh->submitted_at)->not->toBeNull();
});
