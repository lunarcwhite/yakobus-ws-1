<?php

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\LinimasaEventFrekuensiRelationManager;
use App\Models\Employee;
use App\Models\LinimasaEventFrekuensi;
use App\Models\OutputKunciFrekuensiKegiatan;
use App\Models\ProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\CreateUserForEmployee;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    \Illuminate\Database\Eloquent\Model::unguard();

    $mockCreateUser = Mockery::mock(CreateUserForEmployee::class);
    $mockCreateUser->shouldReceive('execute')->andReturnNull();
    app()->instance(CreateUserForEmployee::class, $mockCreateUser);

    if (!Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->unique()->nullable();
            $table->string('password')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('nama')->nullable();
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

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->string('status')->nullable();
            $table->integer('status_approval')->default(0);
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->text('outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('bukti_kehadiran')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('linimasa_event_frekuensis')) {
        Schema::create('linimasa_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('kegiatan')->nullable();
            $table->text('output')->nullable();
            $table->date('rencana_mulai')->nullable();
            $table->date('rencana_selesai')->nullable();
            $table->date('aktual_selesai')->nullable();
            $table->string('url_file')->nullable();
            $table->integer('status')->default(0);
            $table->string('input_phase')->nullable();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('output_kunci_frekuensi_kegiatans')) {
        Schema::create('output_kunci_frekuensi_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->text('output_kunci')->nullable();
            $table->string('target')->nullable();
            $table->string('aktual')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_event_frekuensis')) {
        Schema::create('sasaran_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_peserta_event_frekuensis')) {
        Schema::create('rincian_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor_panitia_frekuensi_persiapans')) {
        Schema::create('aktor_panitia_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_panitia_frekuensi_persiapan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('panitia_event_frekuensi_persiapans')) {
        Schema::create('panitia_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('panitia_event_frekuensis')) {
        Schema::create('panitia_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor_sdm_event_frekuensi_persiapans')) {
        Schema::create('aktor_sdm_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_daftar_sdm_frekuensi_persiapan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('daftar_sdm_event_frekuensi_persiapans')) {
        Schema::create('daftar_sdm_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('daftar_sdm_event_frekuensis')) {
        Schema::create('daftar_sdm_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tujuan_event_frekuensis')) {
        Schema::create('tujuan_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event_frekuensi')->nullable();
            $table->text('tujuan_event')->nullable();
            $table->string('target')->nullable();
            $table->string('aktual')->nullable();
            $table->string('attachment')->nullable();
            $table->timestamps();
        });
    }
});

test('getDefaultPelaksanaanTasks returns core tasks with accurate relation slugs', function () {
    $manager = new LinimasaEventFrekuensiRelationManager();

    $tasks = $manager->getDefaultPelaksanaanTasks(99, null);

    $taskNames = array_column($tasks, 'kegiatan');
    expect($taskNames)->toContain('Update Output Kunci')
        ->and($taskNames)->toContain('Update Hasil Tujuan Event')
        ->and($taskNames)->toContain('Update realisasi rundown')
        ->and($taskNames)->toContain('Update kehadiran peserta')
        ->and($taskNames)->toContain('Update kehadiran panitia')
        ->and($taskNames)->toContain('Update kehadiran sdm');

    $rundownTask = collect($tasks)->firstWhere('kegiatan', 'Update realisasi rundown');
    expect($rundownTask['slug'])->toBe('99/pelaksanaan?relation=realisasi_rundown')
        ->and($rundownTask['input_phase'])->toBe('Implementation and Monitoring');

    $outputTask = collect($tasks)->firstWhere('kegiatan', 'Update Output Kunci');
    expect($outputTask['slug'])->toBe('99/pelaksanaan?relation=output_kunci');

    $tujuanTask = collect($tasks)->firstWhere('kegiatan', 'Update Hasil Tujuan Event');
    expect($tujuanTask['slug'])->toBe('99/pelaksanaan?relation=tujuan_event');
});

test('getDefaultPelaksanaanTasks filters conditional tasks when event has no peserta, panitia, or sdm', function () {
    $program = ProgramKerja::create(['nama_program_kerja' => 'Proker Test']);
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $program->id,
        'nama_kegiatan' => 'Kegiatan Test',
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-08-10',
        'tanggal_selesai' => '2026-08-11',
    ]);

    $manager = new LinimasaEventFrekuensiRelationManager();
    $tasks = $manager->getDefaultPelaksanaanTasks($freq->id, $freq);

    $taskNames = array_column($tasks, 'kegiatan');
    expect($taskNames)->toContain('Update Output Kunci')
        ->and($taskNames)->toContain('Update Hasil Tujuan Event')
        ->and($taskNames)->toContain('Update realisasi rundown')
        ->and($taskNames)->not->toContain('Update kehadiran peserta')
        ->and($taskNames)->not->toContain('Update kehadiran panitia')
        ->and($taskNames)->not->toContain('Update kehadiran sdm');
});

test('generateDefaultPelaksanaanLinimasa creates tasks with status 0 and correct attributes', function () {
    $user = User::create(['name' => 'PIC Test', 'email' => 'pic@test.com', 'password' => 'secret']);
    $employee = Employee::create(['user_id' => $user->id, 'nama' => 'Employee Test']);
    $this->actingAs($user);

    $program = ProgramKerja::create(['nama_program_kerja' => 'Proker Test']);
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $program->id,
        'nama_kegiatan' => 'Kegiatan Test',
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_employee' => $employee->id,
        'tanggal_mulai' => '2026-08-10',
        'tanggal_selesai' => '2026-08-11',
    ]);

    $manager = new LinimasaEventFrekuensiRelationManager();
    $manager->ownerRecord = $freq;

    $createdCount = $manager->generateDefaultPelaksanaanLinimasa();

    expect($createdCount)->toBe(3) // Output, Tujuan, Rundown (karena tidak ada peserta/panitia/sdm)
        ->and(LinimasaEventFrekuensi::where('id_tgl_frekuensi', $freq->id)->count())->toBe(3);

    $rundownLinimasa = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $freq->id)
        ->where('kegiatan', 'Update realisasi rundown')
        ->first();

    expect($rundownLinimasa)->not->toBeNull()
        ->and($rundownLinimasa->status)->toBe(0)
        ->and($rundownLinimasa->aktual_selesai)->toBeNull()
        ->and($rundownLinimasa->input_phase)->toBe('Implementation and Monitoring')
        ->and($rundownLinimasa->slug)->toBe("{$freq->id}/pelaksanaan?relation=realisasi_rundown");
});

test('generateDefaultPelaksanaanLinimasa is idempotent and does not overwrite existing tasks', function () {
    $user = User::create(['name' => 'PIC Test', 'email' => 'pic@test.com', 'password' => 'secret']);
    $employee = Employee::create(['user_id' => $user->id, 'nama' => 'Employee Test']);
    $this->actingAs($user);

    $program = ProgramKerja::create(['nama_program_kerja' => 'Proker Test']);
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $program->id,
        'nama_kegiatan' => 'Kegiatan Test',
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_employee' => $employee->id,
        'tanggal_mulai' => '2026-08-10',
        'tanggal_selesai' => '2026-08-11',
    ]);

    // Pre-create one task as already completed
    LinimasaEventFrekuensi::create([
        'id_tgl_frekuensi' => $freq->id,
        'kegiatan' => 'Update realisasi rundown',
        'output' => 'Realisasi rundown terupdate',
        'input_phase' => 'Implementation and Monitoring',
        'status' => 1,
        'aktual_selesai' => '2026-08-10',
        'slug' => "{$freq->id}/pelaksanaan?relation=realisasi_rundown",
    ]);

    $manager = new LinimasaEventFrekuensiRelationManager();
    $manager->ownerRecord = $freq;

    // First run should create the remaining 2 tasks
    $count1 = $manager->generateDefaultPelaksanaanLinimasa();
    expect($count1)->toBe(2);

    // Existing completed task should still be status 1
    $rundownTask = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $freq->id)
        ->where('kegiatan', 'Update realisasi rundown')
        ->first();
    expect($rundownTask->status)->toBe(1);

    // Second run should create 0 tasks
    $count2 = $manager->generateDefaultPelaksanaanLinimasa();
    expect($count2)->toBe(0);
});

test('generateDefaultPelaksanaanLinimasa detects already filled output kunci and marks status as completed', function () {
    $user = User::create(['name' => 'PIC Test', 'email' => 'pic@test.com', 'password' => 'secret']);
    $employee = Employee::create(['user_id' => $user->id, 'nama' => 'Employee Test']);
    $this->actingAs($user);

    $program = ProgramKerja::create(['nama_program_kerja' => 'Proker Test']);
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $program->id,
        'nama_kegiatan' => 'Kegiatan Test',
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_employee' => $employee->id,
        'tanggal_mulai' => '2026-08-10',
        'tanggal_selesai' => '2026-08-11',
    ]);

    OutputKunciFrekuensiKegiatan::create([
        'id_tgl_frekuensi' => $freq->id,
        'output_kunci' => 'Dokumentasi Video',
        'target' => '1 Video',
        'aktual' => '1 Video selesai diedit',
    ]);

    $manager = new LinimasaEventFrekuensiRelationManager();
    $manager->ownerRecord = $freq;

    $manager->generateDefaultPelaksanaanLinimasa();

    $outputLinimasa = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $freq->id)
        ->where('kegiatan', 'Update Output Kunci')
        ->first();

    expect($outputLinimasa)->not->toBeNull()
        ->and($outputLinimasa->status)->toBe(1)
        ->and($outputLinimasa->aktual_selesai)->not->toBeNull();
});
