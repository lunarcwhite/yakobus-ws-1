<?php

use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use App\Filament\Resources\ProgramKerjas\Pages\ViewProjectReport;
use App\Models\ApprovalLpj;
use App\Models\ApprovalProjectReport;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Budget\LpjBudgetHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Schema::dropIfExists('approval_project_report');
    Schema::dropIfExists('approval_lpj');
    Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::dropIfExists('aktor');
    Schema::dropIfExists('peran');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('employee_organization');
    Schema::dropIfExists('user_organization');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('model_has_roles');
    Schema::dropIfExists('roles');
    Schema::dropIfExists('users');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('bidang');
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

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_bidang')->nullable();
        $table->string('nama_organization');
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->rememberToken();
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
        $table->string('nama')->nullable();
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

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->string('nama_program_kerja')->nullable();
        $table->string('latar_belakang_kebutuhan_isu')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->string('nama_kegiatan')->nullable();
        $table->string('frekuensi')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->timestamp('pelaksanaan_submitted_at')->nullable();
        $table->timestamp('lpj_submitted_at')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('approval_lpj', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi');
        $table->integer('status_lpj')->default(1);
        $table->integer('status_under_review')->default(0);
        $table->timestamp('stamp_waktu_under_review')->nullable();
        $table->integer('status_approved')->default(0);
        $table->timestamp('stamp_waktu_approved')->nullable();
        $table->timestamp('stamp_waktu_executive_director')->nullable();
        $table->text('catatan')->nullable();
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
        $table->unsignedBigInteger('id_peran')->nullable();
        $table->timestamps();
    });

    Model::withoutEvents(function () {
        TahunPelajaran::create(['id' => 1, 'tahun_pelajaran' => '2025/2026', 'is_active' => 1]);
        foreach (['PIC', 'PIC_EVENT', 'UNIT', 'MANAJEMEN', 'SUPER_ADMIN', 'KEPALA_UNIT', 'PLH'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'web']);
        }
    });
});

function prLpjGateProject(array $attributes = []): ProgramKerja
{
    $organization = Organization::firstOrCreate(
        ['nama_organization' => $attributes['nama_program_kerja'] ?? 'Unit Uji'],
        ['nama_organization' => $attributes['nama_program_kerja'] ?? 'Unit Uji']
    );

    $project = null;
    Model::withoutEvents(function () use (&$project, $organization, $attributes) {
        $project = ProgramKerja::create(array_merge([
            'nama_program_kerja' => 'Proker Uji',
            'id_organization' => $organization->id,
            'id_tahun_pelajaran' => 1,
        ], $attributes));
    });

    return $project;
}

function prLpjGateEvent(ProgramKerja $project, mixed $frekuensi, string $name = 'Event Uji'): TanggalPelaksanaanKegiatan
{
    $event = null;
    Model::withoutEvents(function () use (&$event, $project, $frekuensi, $name) {
        $event = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $project->id,
            'nama_kegiatan' => $name,
            'frekuensi' => $frekuensi === null ? null : (string) $frekuensi,
        ]);
    });

    return $event;
}

function prLpjGateFreq(TanggalPelaksanaanKegiatan $event, ?StatusApprovalProposal $lpjStatus = null): TanggalFrekuensiPelaksanaanProject
{
    $freq = null;
    Model::withoutEvents(function () use (&$freq, $event, $lpjStatus) {
        $freq = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-01-31',
            'lpj_submitted_at' => $lpjStatus === null ? null : now(),
        ]);

        if ($lpjStatus !== null) {
            ApprovalLpj::create([
                'id_tgl_frekuensi' => $freq->id,
                'status_lpj' => 1,
                'status_approved' => $lpjStatus,
            ]);
        }
    });

    return $freq;
}

function prLpjGateUser(string $role): User
{
    $user = null;
    Model::withoutEvents(function () use (&$user, $role) {
        $user = User::create([
            'name' => 'User ' . $role,
            'email' => strtolower($role) . '-' . uniqid() . '@mail.test',
            'password' => 'secret',
        ]);
        $user->assignRole($role);
    });

    return $user;
}

function prLpjGateSubmitAction(ProgramKerja $record): \Filament\Actions\Action
{
    $page = new ViewProjectReport();
    $page->record = $record;

    $method = new ReflectionMethod(ViewProjectReport::class, 'getHeaderActions');
    $method->setAccessible(true);
    $actions = $method->invoke($page);

    $action = collect($actions)
        ->flatMap(fn ($a) => $a instanceof \Filament\Actions\ActionGroup ? array_values($a->getFlatActions()) : [$a])
        ->first(fn ($a) => $a instanceof \Filament\Actions\Action && $a->getName() === 'submit_project_report');

    expect($action)->not->toBeNull();
    $action->record($record);

    return $action;
}

function prLpjGateEvaluate(ProgramKerja $record): array
{
    $record->unsetRelation('tanggalPelaksanaanKegiatan');

    return LpjBudgetHelper::evaluateProgramKerjaLpjCompletion($record);
}

test('gate multi-tanggal hanya lolos bila semua LPJ final approved ED', function (array $statuses, bool $complete) {
    $project = prLpjGateProject();
    $event = prLpjGateEvent($project, StatusFrekuensi::Bulanan->value);
    foreach ($statuses as $status) {
        prLpjGateFreq($event, $status);
    }

    $gate = prLpjGateEvaluate($project);

    expect($gate['complete'])->toBe($complete)
        ->and($gate['total'])->toBe(count($statuses));
})->with([
    'semua final ED' => [[
        StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR,
        StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR,
    ], true],
    'satu menunggu Finance' => [[
        StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR,
        StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ], false],
    'satu menunggu PLH' => [[
        StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
    ], false],
    'satu baru submit' => [[
        StatusApprovalProposal::DIAJUKAN,
    ], false],
    'satu rejected' => [[
        StatusApprovalProposal::DIREJECT_FINANCE,
    ], false],
    'satu tanpa record LPJ' => [[null], false],
]);

test('gate single-tanggal selesai oleh satu sibling LPJ final approved', function () {
    $project = prLpjGateProject();
    $event = prLpjGateEvent($project, StatusFrekuensi::Mingguan->value);
    prLpjGateFreq($event, StatusApprovalProposal::DIAJUKAN);
    prLpjGateFreq($event, StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR);
    prLpjGateFreq($event, null);

    $gate = prLpjGateEvaluate($project);

    expect($gate['complete'])->toBeTrue()
        ->and($gate['total'])->toBe(1)
        ->and($gate['approved'])->toBe(1);
});

test('gate single-tanggal gagal bila belum ada sibling final approved', function () {
    $project = prLpjGateProject();
    $event = prLpjGateEvent($project, StatusFrekuensi::Mingguan->value);
    prLpjGateFreq($event, StatusApprovalProposal::DIAJUKAN);
    prLpjGateFreq($event, null);

    expect(prLpjGateEvaluate($project)['complete'])->toBeFalse();
});

test('gate memperlakukan frekuensi null sebagai single-tanggal', function () {
    $project = prLpjGateProject();
    $event = prLpjGateEvent($project, null);
    prLpjGateFreq($event, StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR);
    prLpjGateFreq($event, null);

    expect(prLpjGateEvaluate($project)['complete'])->toBeTrue();
});

test('gate gagal untuk project tanpa event dan event tanpa frekuensi', function () {
    $empty = prLpjGateProject(['nama_program_kerja' => 'Tanpa Event']);
    expect(prLpjGateEvaluate($empty))->toMatchArray(['complete' => false, 'total' => 0]);

    $project = prLpjGateProject(['nama_program_kerja' => 'Tanpa Frekuensi']);
    prLpjGateEvent($project, StatusFrekuensi::Bulanan->value);
    expect(prLpjGateEvaluate($project))->toMatchArray(['complete' => false, 'total' => 1, 'approved' => 0]);
});

test('action submit berhasil untuk PIC bila semua LPJ final approved', function () {
    $project = prLpjGateProject();
    $event = prLpjGateEvent($project, StatusFrekuensi::Bulanan->value);
    prLpjGateFreq($event, StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR);
    prLpjGateFreq($event, StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR);

    $pic = prLpjGateUser('PIC');
    $this->actingAs($pic);

    $action = prLpjGateSubmitAction($project->fresh());
    expect($action->isVisible())->toBeTrue()
        ->and($action->isDisabled())->toBeFalse()
        ->and($action->getTooltip())->toBeNull();

    ($action->getActionFunction())($project->fresh());

    $approval = ApprovalProjectReport::where('id_program_kerja', $project->id)->first();
    expect($approval)->not->toBeNull()
        ->and($approval->status_report)->toBe(1)
        ->and($approval->status_approved)->toBe(StatusApproval::DIAJUKAN);
});

test('action submit disabled dan handler menolak bila LPJ belum final approved', function () {
    $project = prLpjGateProject();
    $event = prLpjGateEvent($project, StatusFrekuensi::Bulanan->value);
    prLpjGateFreq($event, StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR);
    prLpjGateFreq($event, StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);

    $pic = prLpjGateUser('PIC');
    $this->actingAs($pic);

    $action = prLpjGateSubmitAction($project->fresh());
    expect($action->isVisible())->toBeTrue()
        ->and($action->isDisabled())->toBeTrue()
        ->and($action->getTooltip())->toContain('1 dari 2 LPJ belum disetujui penuh');

    ($action->getActionFunction())($project->fresh());

    expect(ApprovalProjectReport::where('id_program_kerja', $project->id)->exists())->toBeFalse();
});

test('handler submit menolak user tanpa role PIC', function () {
    $project = prLpjGateProject();
    $event = prLpjGateEvent($project, StatusFrekuensi::Bulanan->value);
    prLpjGateFreq($event, StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR);

    $this->actingAs(prLpjGateUser('PLH'));

    $action = prLpjGateSubmitAction($project->fresh());
    expect($action->isVisible())->toBeFalse();

    ($action->getActionFunction())($project->fresh());

    expect(ApprovalProjectReport::where('id_program_kerja', $project->id)->exists())->toBeFalse();
});

test('project report rejected dipertahankan dan submit ulang terblokir sampai gate lengkap', function () {
    $project = prLpjGateProject();
    $event = prLpjGateEvent($project, StatusFrekuensi::Bulanan->value);
    $freq = prLpjGateFreq($event, StatusApprovalProposal::DIAJUKAN);

    Model::withoutEvents(function () use ($project) {
        ApprovalProjectReport::create([
            'id_program_kerja' => $project->id,
            'status_report' => 1,
            'status_approved' => StatusApproval::DIREJECT_PLH,
            'stamp_waktu_diajukan' => now()->subDays(2),
            'catatan' => 'Lengkapi bukti outcome',
        ]);
    });

    $pic = prLpjGateUser('PIC');
    $this->actingAs($pic);

    $action = prLpjGateSubmitAction($project->fresh());
    expect($action->isVisible())->toBeTrue()
        ->and($action->isDisabled())->toBeTrue()
        ->and($action->getLabel())->toBe('Submit Ulang Project Report');

    ($action->getActionFunction())($project->fresh());

    $approval = ApprovalProjectReport::where('id_program_kerja', $project->id)->first();
    expect($approval)->not->toBeNull()
        ->and($approval->status_approved)->toBe(StatusApproval::DIREJECT_PLH)
        ->and($approval->catatan)->toBe('Lengkapi bukti outcome');

    Model::withoutEvents(function () use ($freq) {
        ApprovalLpj::where('id_tgl_frekuensi', $freq->id)->update([
            'status_approved' => StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR->value,
        ]);
    });

    $action = prLpjGateSubmitAction($project->fresh());
    expect($action->isDisabled())->toBeFalse();

    ($action->getActionFunction())($project->fresh());

    expect(ApprovalProjectReport::where('id_program_kerja', $project->id)->first()?->status_approved)
        ->toBe(StatusApproval::DIAJUKAN);
});

test('submit manajemen langsung ke antrean PLH bila gate lengkap', function () {
    $project = prLpjGateProject();
    $event = prLpjGateEvent($project, StatusFrekuensi::Sekali->value);
    prLpjGateFreq($event, StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR);

    $org = $project->organization;
    $manajemen = prLpjGateUser('MANAJEMEN');
    Model::withoutEvents(fn () => $manajemen->organizations()->attach($org->id));
    $this->actingAs($manajemen);

    $action = prLpjGateSubmitAction($project->fresh());
    ($action->getActionFunction())($project->fresh());

    expect(ApprovalProjectReport::where('id_program_kerja', $project->id)->first()?->status_approved)
        ->toBe(StatusApproval::DIAJUKAN_KE_PLH);
});

test('command rollback dry-run tidak menghapus dan execute menghapus submitted termasuk final approved', function () {
    $makeSubmitted = function (string $name, StatusApproval $status, ?StatusApprovalProposal $lpjStatus) {
        $project = prLpjGateProject(['nama_program_kerja' => $name]);
        $event = prLpjGateEvent($project, StatusFrekuensi::Bulanan->value);
        prLpjGateFreq($event, $lpjStatus);
        Model::withoutEvents(function () use ($project, $status) {
            ApprovalProjectReport::create([
                'id_program_kerja' => $project->id,
                'status_report' => 1,
                'status_approved' => $status,
                'stamp_waktu_diajukan' => now()->subDay(),
            ]);
        });

        return $project;
    };

    $inFlight = $makeSubmitted('In Flight', StatusApproval::DIAJUKAN, StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
    $finalApproved = $makeSubmitted('Final Approved', StatusApproval::DIAPPROVE_PLH, null);
    $complete = $makeSubmitted('Complete', StatusApproval::DIAJUKAN_KE_PLH, StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR);

    $rejectedProject = prLpjGateProject(['nama_program_kerja' => 'Rejected']);
    $rejectedEvent = prLpjGateEvent($rejectedProject, StatusFrekuensi::Bulanan->value);
    prLpjGateFreq($rejectedEvent, null);
    Model::withoutEvents(function () use ($rejectedProject) {
        ApprovalProjectReport::create([
            'id_program_kerja' => $rejectedProject->id,
            'status_report' => 1,
            'status_approved' => StatusApproval::DIREJECT_KEPALA_UNIT,
            'catatan' => 'Perbaiki refleksi',
        ]);
    });

    Artisan::call('project-report:rollback-incomplete-lpj-submits');
    expect(Artisan::output())->toContain('Kandidat rollback: 2')
        ->and(ApprovalProjectReport::whereIn('id_program_kerja', [$inFlight->id, $finalApproved->id])->count())->toBe(2);

    Artisan::call('project-report:rollback-incomplete-lpj-submits', ['--execute' => true]);

    expect(ApprovalProjectReport::where('id_program_kerja', $inFlight->id)->exists())->toBeFalse()
        ->and(ApprovalProjectReport::where('id_program_kerja', $finalApproved->id)->exists())->toBeFalse()
        ->and(ApprovalProjectReport::where('id_program_kerja', $complete->id)->exists())->toBeTrue()
        ->and(ApprovalProjectReport::where('id_program_kerja', $rejectedProject->id)->first()?->catatan)->toBe('Perbaiki refleksi');

    Artisan::call('project-report:rollback-incomplete-lpj-submits', ['--execute' => true]);
    expect(Artisan::output())->toContain('Kandidat rollback: 0');
});

test('command rollback dapat dibatasi satu project dan menulis CSV', function () {
    $makeSubmitted = function (string $name) {
        $project = prLpjGateProject(['nama_program_kerja' => $name]);
        $event = prLpjGateEvent($project, StatusFrekuensi::Bulanan->value);
        prLpjGateFreq($event, null);
        Model::withoutEvents(function () use ($project) {
            ApprovalProjectReport::create([
                'id_program_kerja' => $project->id,
                'status_report' => 1,
                'status_approved' => StatusApproval::DIAJUKAN,
            ]);
        });

        return $project;
    };

    $target = $makeSubmitted('Target');
    $other = $makeSubmitted('Other');
    $csvPath = sys_get_temp_dir() . '/pr-rollback-' . uniqid() . '.csv';

    try {
        Artisan::call('project-report:rollback-incomplete-lpj-submits', [
            '--execute' => true,
            '--id' => (string) $target->id,
            '--csv' => $csvPath,
        ]);

        expect(ApprovalProjectReport::where('id_program_kerja', $target->id)->exists())->toBeFalse()
            ->and(ApprovalProjectReport::where('id_program_kerja', $other->id)->exists())->toBeTrue()
            ->and(file_get_contents($csvPath))->toContain('DELETED');
    } finally {
        if (is_file($csvPath)) {
            unlink($csvPath);
        }
    }
});
