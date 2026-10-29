<?php

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewPelaksanaan;
use App\Models\Employee;
use App\Models\LinimasaEventFrekuensi;
use App\Models\ProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\CreateUserForEmployee;
use Filament\Actions\Action;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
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

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->text('outcome')->nullable();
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

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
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
            $table->timestamp('pelaksanaan_submitted_at')->nullable();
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
});

function createTestPageAndRecord(?string $submittedAt = null): array
{
    $user = User::create(['name' => 'PIC Test', 'email' => 'pic_' . uniqid() . '@test.com', 'password' => 'secret']);
    $employee = Employee::create(['user_id' => $user->id, 'nama' => 'Employee Test']);

    $program = ProgramKerja::create(['nama_program_kerja' => 'Proker Test']);
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $program->id,
        'nama_kegiatan' => 'Kegiatan Test',
        'id_employee' => $employee->id,
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_employee' => $employee->id,
        'tanggal_mulai' => '2026-08-10',
        'tanggal_selesai' => '2026-08-11',
        'pelaksanaan_submitted_at' => $submittedAt,
    ]);

    $page = new class extends ViewPelaksanaan {
        public \Illuminate\Database\Eloquent\Model|string|int|null $record = null;
        public function getRecord(): \Illuminate\Database\Eloquent\Model
        {
            return $this->record;
        }
        public function getActionsForTest(): array
        {
            return collect($this->getHeaderActions())
                ->flatMap(fn ($action) => $action instanceof \Filament\Actions\ActionGroup ? array_values($action->getFlatActions()) : [$action])
                ->all();
        }
        public function dispatch($event, ...$params)
        {
            // Dummy for test
            return null;
        }
    };
    $page->record = $freq;

    return [$page, $freq, $user, $employee];
}

test('hasDefaultPelaksanaanLinimasa returns false when no default tasks exist and true when they exist', function () {
    [$page, $freq] = createTestPageAndRecord();

    expect($page->hasDefaultPelaksanaanLinimasa($freq))->toBeFalse();

    // Create a non-default task in implementation phase
    LinimasaEventFrekuensi::create([
        'id_tgl_frekuensi' => $freq->id,
        'kegiatan' => 'Custom Task Random',
        'input_phase' => 'Implementation and Monitoring',
        'status' => 0,
    ]);
    expect($page->hasDefaultPelaksanaanLinimasa($freq))->toBeFalse();

    // Create one of default tasks
    LinimasaEventFrekuensi::create([
        'id_tgl_frekuensi' => $freq->id,
        'kegiatan' => 'Update Output Kunci',
        'input_phase' => 'Implementation and Monitoring',
        'status' => 0,
    ]);
    expect($page->hasDefaultPelaksanaanLinimasa($freq))->toBeTrue();
});

test('submit_pelaksanaan action transforms into Generate Linimasa when default linimasa is absent', function () {
    [$page, $freq, $user] = createTestPageAndRecord();
    test()->actingAs($user);

    $actions = $page->getActionsForTest();
    $submitAction = collect($actions)->first(fn($a) => $a->getName() === 'submit_pelaksanaan');

    expect($submitAction)->not->toBeNull();

    // 1. Closures evaluation for "Generate Linimasa" mode
    expect($submitAction->record($freq)->getLabel())->toBe('Generate Linimasa Pelaksanaan')
        ->and($submitAction->record($freq)->getColor())->toBe('success')
        ->and($submitAction->record($freq)->getIcon())->toBe('heroicon-m-clipboard-document-check')
        ->and($submitAction->record($freq)->isDisabled())->toBeFalse()
        ->and($submitAction->record($freq)->getTooltip())->toBe('Klik untuk meng-generate linimasa default pelaksanaan event.')
        ->and($submitAction->record($freq)->getModalHeading())->toBe('Generate Linimasa Default Fase Pelaksanaan?')
        ->and($submitAction->record($freq)->getModalDescription())->toContain('Sistem akan mengecek dan membuat tugas default pelaksanaan')
        ->and($submitAction->record($freq)->getModalSubmitActionLabel())->toBe('Generate Linimasa');

    // 2. Action execution: triggers generation of default tasks
    $submitAction->record($freq)->call();

    // Verify tasks are created
    $tasksCount = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $freq->id)
        ->where('input_phase', 'Implementation and Monitoring')
        ->count();
    expect($tasksCount)->toBeGreaterThanOrEqual(3);

    // pelaksaan_submitted_at must NOT be set yet
    $freq->refresh();
    expect($freq->pelaksanaan_submitted_at)->toBeNull();
});

test('submit_pelaksanaan action transforms into Submit Pelaksanaan Event once default linimasa exists', function () {
    [$page, $freq, $user] = createTestPageAndRecord();
    test()->actingAs($user);

    // Pre-create the default tasks (unfinished)
    LinimasaEventFrekuensi::create([
        'id_tgl_frekuensi' => $freq->id,
        'kegiatan' => 'Update Output Kunci',
        'input_phase' => 'Implementation and Monitoring',
        'status' => 0,
    ]);
    LinimasaEventFrekuensi::create([
        'id_tgl_frekuensi' => $freq->id,
        'kegiatan' => 'Update Hasil Tujuan Event',
        'input_phase' => 'Implementation and Monitoring',
        'status' => 0,
    ]);
    LinimasaEventFrekuensi::create([
        'id_tgl_frekuensi' => $freq->id,
        'kegiatan' => 'Update realisasi rundown',
        'input_phase' => 'Implementation and Monitoring',
        'status' => 0,
    ]);

    $actions = $page->getActionsForTest();
    $submitAction = collect($actions)->first(fn($a) => $a->getName() === 'submit_pelaksanaan');

    // 1. Closures evaluation for "Submit Pelaksanaan" mode (unfinished)
    expect($submitAction->record($freq)->getLabel())->toBe('Submit Pelaksanaan Event')
        ->and($submitAction->record($freq)->getColor())->toBe('info')
        ->and($submitAction->record($freq)->getIcon())->toBe('heroicon-o-check-circle')
        ->and($submitAction->record($freq)->isDisabled())->toBeTrue() // Disabled because tasks are unfinished!
        ->and($submitAction->record($freq)->getTooltip())->toBe('Masih ada 3 tugas pelaksanaan yang belum selesai.')
        ->and($submitAction->record($freq)->getModalHeading())->toBe('Submit Pelaksanaan Event?')
        ->and($submitAction->record($freq)->getModalSubmitActionLabel())->toBe('Submit Pelaksanaan');

    // Triggering action while tasks unfinished should NOT submit
    $submitAction->record($freq)->call();
    $freq->refresh();
    expect($freq->pelaksanaan_submitted_at)->toBeNull();

    // 2. Mark all tasks as finished
    LinimasaEventFrekuensi::where('id_tgl_frekuensi', $freq->id)->update([
        'status' => 1,
        'aktual_selesai' => '2026-08-11',
    ]);

    $freq->refresh();

    expect($submitAction->record($freq)->isDisabled())->toBeFalse() // Enabled!
        ->and($submitAction->record($freq)->getTooltip())->toBe('Submit pelaksanaan event');

    // Trigger action when all finished -> should successfully submit
    $submitAction->record($freq)->call();
    $freq->refresh();
    expect($freq->pelaksanaan_submitted_at)->not->toBeNull();

    // Now that it is submitted, button is disabled with submitted tooltip
    expect($submitAction->record($freq)->isDisabled())->toBeTrue()
        ->and($submitAction->record($freq)->getTooltip())->toBe('Pelaksanaan event sudah disubmit.')
        ->and($submitAction->record($freq)->getLabel())->toBe('Submit Pelaksanaan Event');
});

test('submit_pelaksanaan is hidden for PENGURUS_YAYASAN', function () {
    [$page, $freq, $user] = createTestPageAndRecord();
    $role = Role::create(['name' => 'PENGURUS_YAYASAN']);
    $user->assignRole($role);
    test()->actingAs($user);

    $actions = $page->getActionsForTest();
    $submitAction = collect($actions)->first(fn($a) => $a->getName() === 'submit_pelaksanaan');

    $visibleClosure = $submitAction->isVisible();
    expect($visibleClosure)->toBeFalse();
});
