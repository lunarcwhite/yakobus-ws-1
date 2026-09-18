<?php

use App\Models\HonorEkskur;
use App\Models\PengajuanHonor;
use App\Models\RekapHonorPerOrang;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Schema::dropIfExists('pengajuan_honors');
    Schema::create('pengajuan_honors', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('honorable_id')->nullable();
        $table->string('honorable_type')->nullable();
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->double('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(0);
        $table->double('total_amount', 15, 2)->default(0);
        $table->unsignedTinyInteger('status_approval')->default(0);
        $table->dateTime('submitted_at')->nullable();
        $table->dateTime('approved_at')->nullable();
        $table->dateTime('rejected_at')->nullable();
        $table->dateTime('approved_ku_at')->nullable();
        $table->integer('tahun')->nullable();
        $table->text('catatan')->nullable();
        $table->string('source')->nullable();
        $table->string('tanggal')->nullable();
        $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('honor');
    Schema::create('honor', function (Blueprint $table) {
        $table->id();
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('unit')->nullable();
        $table->string('ekstrakurikuler')->nullable();
        $table->double('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('nama_program_api')->nullable();
        $table->string('guru_pendukung_api')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->string('monitoring_id')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::create('rekap_honor_per_orangs', function (Blueprint $table) {
        $table->id();
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('nama')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->double('total_honor', 15, 2)->default(0);
        $table->double('dibayarkan', 15, 2)->default(0);
        $table->date('tanggal_dibayarkan')->nullable();
        $table->text('catatan')->nullable();
        $table->timestamps();
    });
});

test('honor:clean-orphans dry-run does not delete or update database rows', function () {
    // 1 valid honor
    $validHonor = DB::table('honor')->insertGetId([
        'bulan' => '8',
        'unit' => 'TK',
        'ekstrakurikuler' => 'Tari',
    ]);

    $validPh = DB::table('pengajuan_honors')->insertGetId([
        'honorable_id' => $validHonor,
        'honorable_type' => HonorEkskur::class,
        'bulan' => '8',
        'unit' => 'TK',
        'total_amount' => 100000,
    ]);

    // 1 orphan pengajuan
    $orphanPh = DB::table('pengajuan_honors')->insertGetId([
        'honorable_id' => 99999, // non-existent
        'honorable_type' => HonorEkskur::class,
        'bulan' => '9',
        'unit' => 'SD',
        'total_amount' => 200000,
    ]);

    Artisan::call('honor:clean-orphans', ['--dry-run' => true]);

    expect(DB::table('pengajuan_honors')->where('id', $orphanPh)->exists())->toBeTrue()
        ->and(DB::table('pengajuan_honors')->where('id', $validPh)->exists())->toBeTrue();
});

test('honor:clean-orphans deletes orphaned pengajuan_honors and moves active TK records to target bulan', function () {
    // 1 valid TK honor in bulan 9
    $tkHonor = DB::table('honor')->insertGetId([
        'bulan' => '9',
        'unit' => 'TK',
        'ekstrakurikuler' => 'Tari',
    ]);

    $rekap = DB::table('rekap_honor_per_orangs')->insertGetId([
        'bulan' => '9',
        'nama' => 'Pelatih TK',
        'total_honor' => 150000,
    ]);

    $tkPh = DB::table('pengajuan_honors')->insertGetId([
        'honorable_id' => $tkHonor,
        'honorable_type' => HonorEkskur::class,
        'bulan' => '9',
        'unit' => 'TK',
        'total_amount' => 150000,
        'rekap_honor_per_orang_id' => $rekap,
    ]);

    // 2 orphan pengajuan
    $orphan1 = DB::table('pengajuan_honors')->insertGetId([
        'honorable_id' => 88888,
        'honorable_type' => HonorEkskur::class,
        'bulan' => '9',
        'unit' => 'SD',
        'total_amount' => 300000,
    ]);
    $orphan2 = DB::table('pengajuan_honors')->insertGetId([
        'honorable_id' => 77777,
        'honorable_type' => HonorEkskur::class,
        'bulan' => '8',
        'unit' => 'SMP',
        'total_amount' => 250000,
    ]);

    Artisan::call('honor:clean-orphans', ['--move-tk-to-bulan' => '8']);

    // Orphans deleted
    expect(DB::table('pengajuan_honors')->where('id', $orphan1)->exists())->toBeFalse()
        ->and(DB::table('pengajuan_honors')->where('id', $orphan2)->exists())->toBeFalse();

    // Valid TK records moved to bulan 8
    $updatedHonor = DB::table('honor')->where('id', $tkHonor)->first();
    $updatedPh = DB::table('pengajuan_honors')->where('id', $tkPh)->first();
    $updatedRekap = DB::table('rekap_honor_per_orangs')->where('id', $rekap)->first();

    expect($updatedHonor->bulan)->toBe('8')
        ->and($updatedPh->bulan)->toBe('8')
        ->and($updatedRekap->bulan)->toBe('8');
});
