<?php

namespace Tests\Unit\Event;

use App\Models\Aktor;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\PanitiaEventFrekuensi;
use App\Models\Peran;
use App\Models\PeranPanitia;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Slug\PicProject;
use App\Utils\Event\EventInvolvementHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();
    Cache::flush();

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('nama')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('peran')) {
        Schema::create('peran', function (Blueprint $table) {
            $table->id();
            $table->string('peran')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('peran_panitia')) {
        Schema::create('peran_panitia', function (Blueprint $table) {
            $table->id();
            $table->string('peran_panitia')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->integer('status_approval')->default(1);
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('kode_outcome')->nullable();
            $table->string('outcome')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor')) {
        Schema::create('aktor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_darci')->nullable();
            $table->unsignedBigInteger('id_peran')->nullable();
            $table->string('unit_bagian_terkait')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->integer('frekuensi')->default(0);
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('status_perencanaan')->nullable();
            $table->string('status_persiapan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('panitia_event_frekuensis')) {
        Schema::create('panitia_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_peran_panitia')->nullable();
            $table->text('tugas')->nullable();
            $table->timestamps();
        });
    }
});

it('correctly identifies own event when employee is PIC Event', function () {
    $emp = Employee::create(['nama' => 'Budi Santoso']);
    $event = TanggalPelaksanaanKegiatan::create([
        'id_employee'   => $emp->id,
        'nama_kegiatan' => 'Lomba Sains',
    ]);

    expect(EventInvolvementHelper::isOwnEvent($event, $emp->id))->toBeTrue()
        ->and(EventInvolvementHelper::getInvolvementType($event, $emp->id))->toBe('own')
        ->and(EventInvolvementHelper::getInvolvementLabel($event, $emp->id))->toBe('Event Sendiri (PIC)');
});

it('correctly identifies own event when employee is PIC Project', function () {
    $empPicProject = Employee::create(['nama' => 'Dewi Sartika']);
    $empPicEvent = Employee::create(['nama' => 'Ahmad Dahlan']);

    $peranPic = Peran::create(['peran' => 'PIC Project']);

    $pk = ProgramKerja::create(['nama_program_kerja' => 'Proyek Tahunan']);
    Aktor::create([
        'id_program_kerja' => $pk->id,
        'id_employee'      => $empPicProject->id,
        'id_peran'         => $peranPic->id,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'id_employee'      => $empPicEvent->id, // PIC event adalah orang lain
        'nama_kegiatan'    => 'Workshop Literasi',
    ]);

    // Dewi Sartika adalah PIC Project, jadi ini adalah Event Sendiri bagi Dewi
    expect(EventInvolvementHelper::isOwnEvent($event, $empPicProject->id))->toBeTrue()
        ->and(EventInvolvementHelper::getInvolvementType($event, $empPicProject->id))->toBe('own');
});

it('correctly identifies other event when employee is merely panitia', function () {
    $empPic = Employee::create(['nama' => 'Pak Harun']);
    $empPanitia = Employee::create(['nama' => 'Ibu Siti']);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_employee'   => $empPic->id,
        'nama_kegiatan' => 'Pensi Sekolah',
    ]);

    expect(EventInvolvementHelper::isOwnEvent($event, $empPanitia->id))->toBeFalse()
        ->and(EventInvolvementHelper::getInvolvementType($event, $empPanitia->id))->toBe('other')
        ->and(EventInvolvementHelper::getInvolvementLabel($event, $empPanitia->id))->toBe('Event Rekan (PIC: Pak Harun)');
});

it('correctly scopes queries using applyInvolvementScope and calculates counts', function () {
    $empUser = Employee::create(['nama' => 'User Saya']);
    $empOther = Employee::create(['nama' => 'Rekan Kerja']);

    // Event 1: Dimiliki sendiri oleh $empUser (sebagai PIC Event)
    $event1 = TanggalPelaksanaanKegiatan::create([
        'id_employee'   => $empUser->id,
        'nama_kegiatan' => 'Event Mandiri 1',
    ]);
    $freq1 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event1->id,
    ]);
    $panitia1 = PanitiaEventFrekuensi::create(['id_tgl_frekuensi' => $freq1->id]);

    // Event 2: Dimiliki oleh $empOther
    $event2 = TanggalPelaksanaanKegiatan::create([
        'id_employee'   => $empOther->id,
        'nama_kegiatan' => 'Event Orang Lain 2',
    ]);
    $freq2 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event2->id,
    ]);
    $panitia2 = PanitiaEventFrekuensi::create(['id_tgl_frekuensi' => $freq2->id]);

    $baseQuery = PanitiaEventFrekuensi::query();
    $path = 'tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan';

    // Hitung counts
    $counts = EventInvolvementHelper::getInvolvementCounts($baseQuery, $empUser->id, $path);
    expect($counts['all'])->toBe(2)
        ->and($counts['own'])->toBe(1)
        ->and($counts['other'])->toBe(1);

    // Test tab 'own'
    $ownQuery = clone $baseQuery;
    EventInvolvementHelper::applyInvolvementScope($ownQuery, 'own', $empUser->id, $path);
    $ownResults = $ownQuery->pluck('id')->toArray();
    expect($ownResults)->toBe([$panitia1->id]);

    // Test tab 'other'
    $otherQuery = clone $baseQuery;
    EventInvolvementHelper::applyInvolvementScope($otherQuery, 'other', $empUser->id, $path);
    $otherResults = $otherQuery->pluck('id')->toArray();
    expect($otherResults)->toBe([$panitia2->id]);
});
