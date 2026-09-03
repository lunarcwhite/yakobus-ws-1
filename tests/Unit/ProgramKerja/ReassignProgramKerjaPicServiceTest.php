<?php

namespace Tests\Unit\ProgramKerja;

use App\Models\Aktor;
use App\Models\Darci;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\Peran;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\ProgramKerja\ReassignProgramKerjaPicService;
use App\Slug\PicProject;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('sasaran_peserta_program_kerja');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('kelas');
    Schema::dropIfExists('siswas');
    Schema::dropIfExists('aktor');
    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('employee_organization');
    Schema::dropIfExists('user_organization');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('model_has_roles');
    Schema::dropIfExists('roles');
    Schema::dropIfExists('users');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('peran');
    Schema::dropIfExists('darci');
    Schema::dropIfExists('tahun_pelajaran');
    Schema::dropIfExists('activity_log');

    Schema::create('activity_log', function (Blueprint $table) {
        $table->id();
        $table->string('log_name')->nullable();
        $table->text('description')->nullable();
        $table->nullableMorphs('subject', 'subject');
        $table->nullableMorphs('causer', 'causer');
        $table->json('properties')->nullable();
        $table->uuid('batch_uuid')->nullable();
        $table->string('event')->nullable();
        $table->timestamps();
    });

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
        $table->timestamps();
    });

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->boolean('is_active')->default(1);
        $table->timestamps();
    });

    Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->timestamps();
    });

    Schema::create('kelas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->timestamps();
    });

    Schema::create('siswas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_bidang')->nullable();
        $table->string('nama_organization');
        $table->decimal('anggaran_organization', 15, 2)->default(0);
        $table->decimal('anggaran_awal', 15, 2)->nullable();
        $table->integer('jumlah_siswa')->default(0);
        $table->decimal('anggaran_per_siswa', 15, 2)->default(0);
        $table->decimal('anggaran_event_peserta_didik', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->timestamps();
    });

    Schema::create('roles', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('guard_name')->default('web');
        $table->timestamps();
    });

    Schema::create('model_has_roles', function (Blueprint $table) {
        $table->unsignedBigInteger('role_id');
        $table->string('model_type');
        $table->unsignedBigInteger('model_id');
        $table->primary(['role_id', 'model_id', 'model_type']);
    });

    Schema::create('user_organization', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_user')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->unsignedBigInteger('organization_id')->nullable();
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('nama');
        $table->string('email')->nullable();
        $table->string('unit')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('employee_organization', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_employee');
        $table->unsignedBigInteger('id_organization');
        $table->timestamps();
    });

    Schema::create('peran', function (Blueprint $table) {
        $table->id();
        $table->string('peran');
        $table->timestamps();
    });

    Schema::create('darci', function (Blueprint $table) {
        $table->id();
        $table->string('darci');
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->unsignedBigInteger('id_program_organization')->nullable();
        $table->unsignedBigInteger('id_kategori_outcome')->nullable();
        $table->unsignedBigInteger('id_tujuan_strategis')->nullable();
        $table->unsignedBigInteger('id_kategori_program_kerja')->nullable();
        $table->string('nama_program_kerja')->nullable();
        $table->string('kode_program_kerja')->nullable();
        $table->string('status')->nullable();
        $table->integer('status_approval')->default(0);
        $table->integer('status_input_project')->default(1);
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('frekuensi')->default('0');
        $table->integer('is_active')->default(1);
        $table->timestamps();
    });

    Schema::create('aktor', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_employee');
        $table->unsignedBigInteger('id_darci')->nullable();
        $table->unsignedBigInteger('id_peran')->nullable();
        $table->string('unit_bagian_terkait')->nullable();
        $table->text('keterangan')->nullable();
        $table->timestamps();
    });

    // Seed master data
    TahunPelajaran::create(['id' => 1, 'tahun_pelajaran' => '2025/2026', 'is_active' => 1]);
    Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::create(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::create(['name' => 'PIC', 'guard_name' => 'web']);
    Role::create(['name' => 'PIC_EVENT', 'guard_name' => 'web']);
    Peran::create(['id' => 1, 'peran' => 'PIC Project']);
    Darci::create(['id' => 1, 'darci' => 'Responsible']);
    Darci::create(['id' => 2, 'darci' => 'Accountable']);
});

test('canReassign returns true when PIC Project is NOT registered as a PIC Event in the project', function () {
    $org = Organization::create(['id' => 1, 'nama_organization' => 'SMP']);

    $superAdmin = User::create(['name' => 'Admin', 'email' => 'admin@mail.com', 'password' => 'secret']);
    $superAdmin->assignRole('SUPER_ADMIN');

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Festival Budaya',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => 1,
    ]);

    // PIC Project: Pegawai Lama (Resigned)
    $empLama = Employee::create(['nama' => 'Budi Lama', 'is_active' => false]);
    Aktor::create([
        'id_program_kerja' => $proker->id,
        'id_employee' => $empLama->id,
        'id_peran' => 1, // PIC Project
        'id_darci' => 1,
    ]);

    // PIC Events: Pegawai Event A & B
    $empEventA = Employee::create(['nama' => 'Siti Event', 'is_active' => true]);
    $empEventB = Employee::create(['nama' => 'Doni Event', 'is_active' => true]);

    TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'id_employee' => $empEventA->id,
        'nama_kegiatan' => 'Lomba Tari',
    ]);
    TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'id_employee' => $empEventB->id,
        'nama_kegiatan' => 'Pameran Seni',
    ]);

    // Budi Lama is NOT one of the event PICs
    expect(ReassignProgramKerjaPicService::canReassign($proker, $superAdmin))->toBeTrue();
});

test('canReassign returns false when PIC Project IS already one of the PIC Events', function () {
    $org = Organization::create(['id' => 1, 'nama_organization' => 'SMP']);

    $superAdmin = User::create(['name' => 'Admin', 'email' => 'admin@mail.com', 'password' => 'secret']);
    $superAdmin->assignRole('SUPER_ADMIN');

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Festival Budaya',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => 1,
    ]);

    $empAktif = Employee::create(['nama' => 'Siti Dual', 'is_active' => true]);

    // Siti is PIC Project
    Aktor::create([
        'id_program_kerja' => $proker->id,
        'id_employee' => $empAktif->id,
        'id_peran' => 1,
        'id_darci' => 1,
    ]);

    // Siti is ALSO PIC Event
    TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'id_employee' => $empAktif->id,
        'nama_kegiatan' => 'Lomba Tari',
    ]);

    // Because Siti IS already one of the PIC Events, action should NOT appear
    expect(ReassignProgramKerjaPicService::canReassign($proker, $superAdmin))->toBeFalse();
});

test('canReassign validates Kepala Unit organization ownership (Anti-IDOR)', function () {
    $orgSmp = Organization::create(['id' => 1, 'nama_organization' => 'SMP']);
    $orgSma = Organization::create(['id' => 2, 'nama_organization' => 'SMA']);

    $kepalaSmp = User::create(['name' => 'KU SMP', 'email' => 'kusmp@mail.com', 'password' => 'secret']);
    $kepalaSmp->assignRole('KEPALA_UNIT');
    $kepalaSmp->organizations()->attach($orgSmp->id);

    $prokerSma = ProgramKerja::create([
        'nama_program_kerja' => 'Olimpiade SMA',
        'id_organization' => $orgSma->id,
        'id_tahun_pelajaran' => 1,
    ]);

    $empEvent = Employee::create(['nama' => 'Guru SMA', 'is_active' => true]);
    TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerSma->id,
        'id_employee' => $empEvent->id,
    ]);

    // Kepala SMP cannot reassign SMA's project
    expect(ReassignProgramKerjaPicService::canReassign($prokerSma, $kepalaSmp))->toBeFalse();

    // Kepala SMP CAN reassign their own project
    $prokerSmp = ProgramKerja::create([
        'nama_program_kerja' => 'Olimpiade SMP',
        'id_organization' => $orgSmp->id,
        'id_tahun_pelajaran' => 1,
    ]);
    TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerSmp->id,
        'id_employee' => $empEvent->id,
    ]);
    expect(ReassignProgramKerjaPicService::canReassign($prokerSmp, $kepalaSmp))->toBeTrue();
});

test('getAvailablePicEventOptions returns only active PIC Events of that project', function () {
    $org = Organization::create(['id' => 1, 'nama_organization' => 'SMP']);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Pekan Olahraga',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => 1,
    ]);

    $empActive1 = Employee::create(['nama' => 'Agus Aktif', 'is_active' => true]);
    $empActive2 = Employee::create(['nama' => 'Bambang Aktif', 'is_active' => true]);
    $empResigned = Employee::create(['nama' => 'Caca Resign', 'is_active' => false]);
    $empOther = Employee::create(['nama' => 'Dedi Lain', 'is_active' => true]); // not in this project

    TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'id_employee' => $empActive1->id]);
    TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'id_employee' => $empActive2->id]);
    TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'id_employee' => $empResigned->id]);

    $options = ReassignProgramKerjaPicService::getAvailablePicEventOptions($proker);

    expect($options)->toHaveKey($empActive1->id, 'Agus Aktif')
        ->and($options)->toHaveKey($empActive2->id, 'Bambang Aktif')
        ->and($options)->not->toHaveKey($empResigned->id)
        ->and($options)->not->toHaveKey($empOther->id);
});

test('reassign updates aktor and assigns role PIC to the new employee', function () {
    $org = Organization::create(['id' => 1, 'nama_organization' => 'SMP']);
    $admin = User::create(['name' => 'Admin', 'email' => 'admin@mail.com', 'password' => 'secret']);
    $admin->assignRole('SUPER_ADMIN');

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Science Camp',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => 1,
    ]);

    $empOld = Employee::create(['nama' => 'PIC Lama', 'is_active' => false]);
    $empNew = Employee::create(['nama' => 'PIC Baru Dari Event', 'is_active' => true]);

    // Initial PIC Project
    Aktor::create([
        'id_program_kerja' => $proker->id,
        'id_employee' => $empOld->id,
        'id_peran' => 1,
        'id_darci' => 1,
    ]);

    // Register empNew as PIC Event
    TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'id_employee' => $empNew->id,
        'nama_kegiatan' => 'Workshop Fisika',
    ]);

    $service = new ReassignProgramKerjaPicService();
    $updated = $service->reassign($proker, $empNew->id, 'PIC lama telah keluar yayasan', $admin);

    // Verify aktor table was updated
    $picAktor = $proker->aktor()->where('id_peran', 1)->first();
    expect($picAktor->id_employee)->toBe($empNew->id)
        ->and($picAktor->keterangan)->toBe('PIC lama telah keluar yayasan');

    // Verify user account created and role PIC assigned
    $empNew->refresh();
    expect($empNew->user_id)->not->toBeNull();
    expect($empNew->user->hasRole('PIC'))->toBeTrue();

    // Now canReassign should return false because PIC Project IS now one of the PIC Events!
    expect(ReassignProgramKerjaPicService::canReassign($proker, $admin))->toBeFalse();
});

test('reassign rejects unauthorized attempts', function () {
    $org = Organization::create(['id' => 1, 'nama_organization' => 'SMP']);
    $userNonAdmin = User::create(['name' => 'Staff Biasa', 'email' => 'staff@mail.com', 'password' => 'secret']);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Study Tour',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => 1,
    ]);

    $empNew = Employee::create(['nama' => 'PIC Event', 'is_active' => true]);
    TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'id_employee' => $empNew->id,
    ]);

    $service = new ReassignProgramKerjaPicService();

    expect(fn() => $service->reassign($proker, $empNew->id, null, $userNonAdmin))
        ->toThrow(AuthorizationException::class);
});

test('reassign rejects employee not in this project PIC Event list', function () {
    $org = Organization::create(['id' => 1, 'nama_organization' => 'SMP']);
    $admin = User::create(['name' => 'Admin', 'email' => 'admin@mail.com', 'password' => 'secret']);
    $admin->assignRole('SUPER_ADMIN');

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Study Tour',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => 1,
    ]);

    $empProjectEvent = Employee::create(['nama' => 'PIC Event Proker Ini', 'is_active' => true]);
    $empOtherEvent = Employee::create(['nama' => 'PIC Proker Lain', 'is_active' => true]);

    TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'id_employee' => $empProjectEvent->id,
    ]);

    $service = new ReassignProgramKerjaPicService();

    expect(fn() => $service->reassign($proker, $empOtherEvent->id, null, $admin))
        ->toThrow(ValidationException::class);
});
