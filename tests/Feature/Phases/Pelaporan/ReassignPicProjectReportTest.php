<?php

use App\Enums\StatusApproval;
use App\Filament\Resources\ProgramKerjas\RelationManagers\IndikatorOutcomeRelationManager;
use App\Models\Aktor;
use App\Models\ApprovalProjectReport;
use App\Models\Darci;
use App\Models\Employee;
use App\Models\IndikatorOutcome;
use App\Models\Organization;
use App\Models\Outcome;
use App\Models\Peran;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\ProgramKerja\ReassignProgramKerjaPicService;
use App\Utils\Formater\ProgramKerjaPicPicker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('approval_project_report');
    Schema::dropIfExists('indikator_outcomes');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('sasaran_peserta_program_kerja');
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

    Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->string('kode_outcome')->nullable();
        $table->timestamps();
    });

    Schema::create('indikator_outcomes', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_outcome');
        $table->text('indikator_outcome')->nullable();
        $table->string('aktual')->nullable();
        $table->string('attachment')->nullable();
        $table->timestamps();
    });

    Schema::create('approval_project_report', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->integer('status_report')->default(0);
        $table->integer('status_under_review')->default(0);
        $table->dateTime('stamp_waktu_under_review')->nullable();
        $table->integer('status_approved')->default(0);
        $table->dateTime('stamp_waktu_approved')->nullable();
        $table->dateTime('stamp_waktu_diajukan')->nullable();
        $table->dateTime('stamp_waktu_diapprove_kepala_unit')->nullable();
        $table->dateTime('stamp_waktu_rejected_kepala_unit')->nullable();
        $table->dateTime('stamp_waktu_diajukan_ke_plh')->nullable();
        $table->dateTime('stamp_waktu_diapprove_plh')->nullable();
        $table->dateTime('stamp_waktu_rejected_plh')->nullable();
        $table->text('catatan')->nullable();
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

    TahunPelajaran::create(['id' => 1, 'tahun_pelajaran' => '2025/2026', 'is_active' => 1]);
    Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::create(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::create(['name' => 'PIC', 'guard_name' => 'web']);
    Role::create(['name' => 'PIC_EVENT', 'guard_name' => 'web']);
    Peran::create(['id' => 1, 'peran' => 'PIC Project']);
    Darci::create(['id' => 1, 'darci' => 'Responsible']);
    Darci::create(['id' => 2, 'darci' => 'Accountable']);
});

test('full edge case flow: resigned PIC Project is reassigned to active PIC Event enabling Project Report submission', function () {
    $org = Organization::create(['id' => 1, 'nama_organization' => 'SMP']);

    $kepalaUnit = User::create(['name' => 'Kepala SMP', 'email' => 'ku@mail.com', 'password' => 'secret']);
    $kepalaUnit->assignRole('KEPALA_UNIT');
    $kepalaUnit->organizations()->attach($org->id);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Pameran Karya Sains',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => 1,
    ]);

    // Outcome & Indikator
    $outcome = Outcome::create(['id_program_kerja' => $proker->id]);
    $indikator = IndikatorOutcome::create([
        'id_outcome' => $outcome->id,
        'indikator_outcome' => 'Tercapai 90% partisipasi siswa',
    ]);

    // Employee A: PIC Project yang sudah keluar dari yayasan (is_active = false)
    $empLama = Employee::create(['nama' => 'Pak Rudi Resign', 'is_active' => false]);
    Aktor::create([
        'id_program_kerja' => $proker->id,
        'id_employee' => $empLama->id,
        'id_peran' => 1, // PIC Project
        'id_darci' => 1,
    ]);

    // Employee B: PIC Event aktif yang menjalankan kegiatan
    $empEvent = Employee::create(['nama' => 'Bu Ani PIC Event', 'is_active' => true]);
    $userEvent = User::create(['name' => 'Bu Ani', 'email' => 'ani@mail.com', 'password' => 'secret']);
    $userEvent->assignRole('PIC_EVENT');
    $empEvent->update(['user_id' => $userEvent->id]);

    TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'id_employee' => $empEvent->id,
        'nama_kegiatan' => 'Kegiatan Pameran Utama',
    ]);

    // 1. Verifikasi kondisi awal:
    // Bu Ani BUKAN PIC Project
    Auth::login($userEvent);
    $picActorsBefore = ProgramKerjaPicPicker::getPicAktor($proker);
    $isPicBefore = $picActorsBefore->contains(fn($a) => $a->employee?->user_id == $userEvent->id);
    expect($isPicBefore)->toBeFalse();

    // Reassign action IS visible to Kepala Unit (because PIC Project Rudi is not in events)
    expect(ReassignProgramKerjaPicService::canReassign($proker, $kepalaUnit))->toBeTrue();

    // 2. Kepala Unit mengeksekusi pengalihan PIC Project ke Bu Ani (PIC Event)
    $service = new ReassignProgramKerjaPicService();
    $service->reassign($proker, $empEvent->id, 'Pengalihan karena Pak Rudi keluar dari yayasan', $kepalaUnit);

    // 3. Verifikasi kondisi pasca pengalihan:
    $proker->refresh();
    $picActorsAfter = ProgramKerjaPicPicker::getPicAktor($proker);
    $isPicAfter = $picActorsAfter->contains(fn($a) => $a->employee?->user_id == $userEvent->id);
    expect($isPicAfter)->toBeTrue();

    // Bu Ani sekarang memiliki role PIC
    $userEvent->refresh();
    expect($userEvent->hasRole('PIC'))->toBeTrue();

    // Tombol Ganti PIC Project sekarang OTOMATIS HILANG karena PIC Project sudah merupakan salah satu PIC Event
    expect(ReassignProgramKerjaPicService::canReassign($proker, $kepalaUnit))->toBeFalse();

    // 4. Bu Ani sekarang dapat mengisi Indikator Outcome dan men-submit Project Report
    $indikator->update([
        'aktual' => '95%',
    ]);
    expect($indikator->fresh()->aktual)->toBe('95%');

    // Bu Ani men-submit Project Report
    $report = ApprovalProjectReport::create([
        'id_program_kerja' => $proker->id,
        'status_report' => 1,
        'status_approved' => StatusApproval::DIAJUKAN,
        'stamp_waktu_diajukan' => now(),
    ]);

    expect($report->status_approved)->toBe(StatusApproval::DIAJUKAN)
        ->and($proker->fresh()->approvalProjectReport->status_approved)->toBe(StatusApproval::DIAJUKAN);
});
