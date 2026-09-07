<?php

namespace Tests\Unit\ProgramKerja;

use App\Models\AnggaranProgramKerja;
use App\Models\FaseAktifitas;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('anggaran_program_kerja');
    Schema::dropIfExists('sasaran_peserta_program_kerja');
    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::dropIfExists('fase_program_kerja');
    Schema::dropIfExists('fase_aktifitas');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('aktor');
    Schema::dropIfExists('peran');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('tahun_pelajaran');

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran')->default('2025/2026');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization')->default('SD');
        $table->decimal('anggaran_organization', 15, 2)->default(0);
        $table->decimal('anggaran_event_peserta_didik', 15, 2)->default(0);
        $table->dateTime('tanggal_kunci_design_phase')->nullable();
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('nama_program_kerja')->nullable();
        $table->text('latar_belakang_kebutuhan_isu')->nullable();
        $table->text('latar_belakang_konteks')->nullable();
        $table->date('tanggal_mulai_rentang_program')->nullable();
        $table->date('tanggal_selesai_rentang_program')->nullable();
        $table->text('kriteria_sasaran_peserta')->nullable();
        $table->unsignedBigInteger('id_tujuan_strategis')->nullable();
        $table->unsignedBigInteger('id_kategori_outcome')->nullable();
        $table->string('status_approval')->default('Draft');
        $table->string('status_input_project')->default('Utama');
        $table->decimal('max_anggaran', 15, 2)->default(0);
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->decimal('total_budget_line', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
        $table->timestamps();
    });

    Schema::create('siswas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('fase_aktifitas', function (Blueprint $table) {
        $table->id();
        $table->string('fase');
        $table->timestamps();
    });

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->string('outcome')->nullable();
        $table->timestamps();
    });

    Schema::create('kelas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->timestamps();
    });

    Schema::create('jenjang', function (Blueprint $table) {
        $table->id();
        $table->string('jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->string('nama_kegiatan')->nullable();
        $table->date('tanggal_mulai_kegiatan')->nullable();
        $table->date('tanggal_selesai_kegiatan')->nullable();
        $table->timestamps();
    });

    Schema::create('fase_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_fase_aktifitas');
        $table->timestamps();
    });

    Schema::create('aktor', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('id_peran')->nullable();
        $table->timestamps();
    });

    Schema::create('peran', function (Blueprint $table) {
        $table->id();
        $table->string('peran')->nullable();
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama')->nullable();
        $table->timestamps();
    });

    TahunPelajaran::create(['id' => 1, 'tahun_pelajaran' => '2025/2026', 'is_active' => true]);
    Organization::withoutEvents(function () {
        Organization::create(['id' => 1, 'nama_organization' => 'SD']);
    });
    FaseAktifitas::create(['id' => 1, 'fase' => 'Design']);
});

test('getIncompleteFields uses instance memoization to avoid redundant evaluations', function () {
    $proker = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'id_tahun_pelajaran' => 1,
        'id_organization' => 1,
        'nama_program_kerja' => 'Project Test',
    ]));

    // Panggilan pertama menghitung dan mengisi cache
    $missing1 = $proker->getIncompleteFields();
    expect($missing1)->toContain('Latar Belakang Kebutuhan Isu');

    // Ubah atribut di memory tanpa update database
    $proker->latar_belakang_kebutuhan_isu = 'Sudah Diisi';

    // Panggilan kedua tanpa forceRefresh harus mengembalikan hasil cache lama
    $missing2 = $proker->getIncompleteFields();
    expect($missing2)->toBe($missing1);

    // Dengan forceRefresh: true, harus menghitung ulang
    $missing3 = $proker->getIncompleteFields(forceRefresh: true);
    expect($missing3)->not->toContain('Latar Belakang Kebutuhan Isu');
});

test('getAnggaranUrl uses relationLoaded collection without firing value query', function () {
    $proker = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'id_tahun_pelajaran' => 1,
        'id_organization' => 1,
        'nama_program_kerja' => 'Project Budget Test',
    ]));

    $anggaran = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'total_budget_line' => 1000000,
    ]);

    // Load relation
    $proker->load('anggaranProgramKerja');
    expect($proker->relationLoaded('anggaranProgramKerja'))->toBeTrue();

    // Hitung query database saat memanggil getAnggaranUrl
    DB::enableQueryLog();
    $url = $proker->getAnggaranUrl(isEdit: true);
    $queries = DB::getQueryLog();

    // Tidak boleh ada query SQL baru karena relasi sudah dimuat
    expect($queries)->toBeEmpty()
        ->and($url)->toContain(route('filament.admin.resources.anggaran-program-kerjas.edit', ['record' => $anggaran->id]));
});

test('getCachedFaseAktifitas caches master data statically', function () {
    $fases1 = ProgramKerja::getCachedFaseAktifitas();
    expect($fases1)->not->toBeEmpty();

    DB::enableQueryLog();
    $fases2 = ProgramKerja::getCachedFaseAktifitas();
    $queries = DB::getQueryLog();

    expect($queries)->toBeEmpty()
        ->and($fases2->count())->toBe($fases1->count());
});
