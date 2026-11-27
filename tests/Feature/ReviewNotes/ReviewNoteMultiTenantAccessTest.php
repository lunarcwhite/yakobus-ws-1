<?php

use App\Enums\ReviewNoteStatus;
use App\Enums\ReviewNoteType;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\Peran;
use App\Models\ProgramKerja;
use App\Models\ProgramKerjaAktor;
use App\Models\ReviewNote;
use App\Models\TahunPelajaran;
use App\Models\User;
use App\Services\ReviewNotes\ReviewNoteService;
use App\Slug\PicProject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Model::unguard();

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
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
            $table->string('nama_organization');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_organization');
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

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_tahun_pelajaran');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_kerja');
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->integer('status_approval')->default(0);
            $table->string('status_changed_by')->nullable();
            $table->string('status_phase')->nullable();
            $table->integer('status_input_project')->default(1);
            $table->string('kode_program_kerja')->nullable();
            $table->dateTime('stamps_diajukan')->nullable();
            $table->dateTime('stamps_diapprove_kepala_unit')->nullable();
            $table->dateTime('stamps_diapprove_plh')->nullable();
            $table->dateTime('batas_waktu_diapprove')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    if (!Schema::hasTable('aktor')) {
        Schema::create('aktor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->unsignedBigInteger('id_employee');
            $table->unsignedBigInteger('id_peran');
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

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('review_notes')) {
        Schema::create('review_notes', function (Blueprint $table) {
            $table->id();
            $table->morphs('notable');
            $table->foreignId('parent_id')->nullable()->constrained('review_notes')->cascadeOnDelete();
            $table->string('section')->nullable()->index();
            $table->string('type')->default('revision_reject')->index();
            $table->string('status')->default('open')->index();
            $table->boolean('is_unread')->default(true)->index();
            $table->text('note');
            $table->json('attachments')->nullable();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);
});

it('scopes pending revisions by organization so users do not see notes from other units', function () {
    $tp = TahunPelajaran::create(['nama_tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $orgTK = Organization::create(['nama_organization' => 'TK']);
    $orgSD = Organization::create(['nama_organization' => 'SD']);

    $userTK = User::create(['name' => 'KU TK', 'email' => 'ku_tk_scope@example.com', 'password' => bcrypt('password')]);
    $userTK->assignRole('KEPALA_UNIT');
    $userTK->organizations()->attach($orgTK->id);

    $userSD = User::create(['name' => 'KU SD', 'email' => 'ku_sd_scope@example.com', 'password' => bcrypt('password')]);
    $userSD->assignRole('KEPALA_UNIT');
    $userSD->organizations()->attach($orgSD->id);

    $reviewer = User::create(['name' => 'PLH Reviewer', 'email' => 'plh_scope@example.com', 'password' => bcrypt('password')]);
    $reviewer->assignRole('PLH');

    // Project in TK with open note
    $projectTK = ProgramKerja::create([
        'nama_program_kerja' => 'Proker TK',
        'id_organization' => $orgTK->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);
    $noteTK = $projectTK->addReviewNote(
        note: 'Revisi latar belakang TK',
        type: ReviewNoteType::REVISION_REJECT,
        userId: $reviewer->id
    );

    // Project in SD with open note
    $projectSD = ProgramKerja::create([
        'nama_program_kerja' => 'Proker SD',
        'id_organization' => $orgSD->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);
    $noteSD = $projectSD->addReviewNote(
        note: 'Revisi anggaran SD',
        type: ReviewNoteType::REVISION_REJECT,
        userId: $reviewer->id
    );

    $service = app(ReviewNoteService::class);

    $pendingTK = $service->getPendingRevisionsForUser($userTK);
    expect($pendingTK)->toHaveCount(1)
        ->and($pendingTK->first()->id)->toBe($noteTK->id)
        ->and($pendingTK->first()->note)->toBe('Revisi latar belakang TK');

    // KU SD should only see the note for SD!
    $pendingSD = $service->getPendingRevisionsForUser($userSD);
    expect($pendingSD)->toHaveCount(1)
        ->and($pendingSD->first()->id)->toBe($noteSD->id)
        ->and($pendingSD->first()->note)->toBe('Revisi anggaran SD');

    // PLH (Reviewer role only) should see 0 pending revisions to fix
    $pendingPLH = $service->getPendingRevisionsForUser($reviewer);
    expect($pendingPLH)->toHaveCount(0);
});

it('scopes pending revisions for PIC to only their assigned projects', function () {
    $tp = TahunPelajaran::create(['nama_tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'SMP']);

    $picA = User::create(['name' => 'PIC A', 'email' => 'pic_a@example.com', 'password' => bcrypt('password')]);
    $picA->assignRole('PIC');
    $picA->organizations()->attach($org->id);
    $empA = Employee::create(['user_id' => $picA->id, 'nama' => 'Employee A']);

    $picB = User::create(['name' => 'PIC B', 'email' => 'pic_b@example.com', 'password' => bcrypt('password')]);
    $picB->assignRole('PIC');
    $picB->organizations()->attach($org->id);
    $empB = Employee::create(['user_id' => $picB->id, 'nama' => 'Employee B']);

    $reviewer = User::create(['name' => 'KU SMP', 'email' => 'ku_smp@example.com', 'password' => bcrypt('password')]);
    $reviewer->assignRole('KEPALA_UNIT');

    $peranPic = Peran::firstOrCreate(['peran' => 'PIC Project']);

    // Project 1 assigned to PIC A
    $project1 = ProgramKerja::create(['nama_program_kerja' => 'Proker 1', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);
    \App\Models\Aktor::create(['id_program_kerja' => $project1->id, 'id_employee' => $empA->id, 'id_peran' => $peranPic->id]);
    $note1 = $project1->addReviewNote(note: 'Revisi Proker 1', userId: $reviewer->id);

    // Project 2 assigned to PIC B
    $project2 = ProgramKerja::create(['nama_program_kerja' => 'Proker 2', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);
    \App\Models\Aktor::create(['id_program_kerja' => $project2->id, 'id_employee' => $empB->id, 'id_peran' => $peranPic->id]);
    $note2 = $project2->addReviewNote(note: 'Revisi Proker 2', userId: $reviewer->id);

    $service = app(ReviewNoteService::class);

    // PIC A only sees Proker 1
    $pendingA = $service->getPendingRevisionsForUser($picA);
    expect($pendingA)->toHaveCount(1)
        ->and($pendingA->first()->id)->toBe($note1->id);

    // PIC B only sees Proker 2
    $pendingB = $service->getPendingRevisionsForUser($picB);
    expect($pendingB)->toHaveCount(1)
        ->and($pendingB->first()->id)->toBe($note2->id);
});

it('renders UnifiedNotificationCenter with strict multi-unit isolation in Livewire', function () {
    $tp = TahunPelajaran::create(['nama_tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $orgTK = Organization::create(['nama_organization' => 'TK']);
    $orgSD = Organization::create(['nama_organization' => 'SD']);

    $userTK = User::create(['name' => 'KU TK Livewire', 'email' => 'ku_tk_lw@example.com', 'password' => bcrypt('password')]);
    $userTK->assignRole('KEPALA_UNIT');
    $userTK->organizations()->attach($orgTK->id);

    $userSD = User::create(['name' => 'KU SD Livewire', 'email' => 'ku_sd_lw@example.com', 'password' => bcrypt('password')]);
    $userSD->assignRole('KEPALA_UNIT');
    $userSD->organizations()->attach($orgSD->id);

    $reviewer = User::create(['name' => 'PLH Reviewer LW', 'email' => 'plh_lw@example.com', 'password' => bcrypt('password')]);
    $reviewer->assignRole('PLH');

    // Only TK has an open note
    $projectTK = ProgramKerja::create([
        'nama_program_kerja' => 'Pentas Seni TK',
        'id_organization' => $orgTK->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);
    $projectTK->addReviewNote(
        note: 'Revisi khusus TK hanya untuk TK',
        type: ReviewNoteType::REVISION_REJECT,
        userId: $reviewer->id
    );

    // 1. As KU TK: should see the note
    $this->actingAs($userTK);
    Livewire::test(\App\Livewire\Topbar\UnifiedNotificationCenter::class)
        ->assertSee('Revisi khusus TK hanya untuk TK')
        ->assertSee('1'); // badge count 1

    // 2. As KU SD: should NOT see the note from TK, and badge is 0
    $this->actingAs($userSD);
    Livewire::test(\App\Livewire\Topbar\UnifiedNotificationCenter::class)
        ->assertDontSee('Revisi khusus TK hanya untuk TK')
        ->assertSee('Semua dokumen & tugas terpantau rapi');
});

beforeEach(require __DIR__.'/../../Fixtures/EventTambahanNotificationSchema.php');
