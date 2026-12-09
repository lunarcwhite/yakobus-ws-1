<?php

use App\Enums\ReviewNoteStatus;
use App\Enums\ReviewNoteType;
use App\Enums\StatusApproval;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\ReviewNote;
use App\Models\TahunPelajaran;
use App\Models\User;
use App\Services\BuatCatatanRevisi;
use App\Services\ProgramKerjaStatusUpdater;
use App\Services\ReviewNotes\ReviewNoteService;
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

    if (!Schema::hasTable('activity_log')) {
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

    if (!Schema::hasTable('revisi_program_kerja')) {
        Schema::create('revisi_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->unsignedBigInteger('id_user');
            $table->string('bagian_yang_perlu_direvisi')->nullable();
            $table->text('keterangan_revisi')->nullable();
            $table->integer('status_revisi')->default(1);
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

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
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
});

it('creates both legacy revisi and unified review notes when project is rejected', function () {
    $ku = User::create([
        'name' => 'Kepala Unit TK',
        'email' => 'ku_tk@example.com',
        'password' => bcrypt('password'),
    ]);

    $org = Organization::create(['nama_organization' => 'TK']);
    $tp = TahunPelajaran::create(['nama_tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $project = ProgramKerja::create([
        'nama_program_kerja' => 'Pentas Seni Anak',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAJUKAN->value,
    ]);

    $buatRevisi = app(BuatCatatanRevisi::class);
    $buatRevisi->execute(
        record: $project,
        data: [
            'revisi' => [
                [
                    'bagian_yang_perlu_direvisi' => 'Target Outcome',
                    'keterangan_revisi' => 'Target jumlah peserta belum realistis.',
                ],
            ],
        ],
        actor: $ku
    );

    // 1. Verify legacy table write
    expect($project->revisiProgramKerja)->toHaveCount(1)
        ->and($project->revisiProgramKerja->first()->keterangan_revisi)->toBe('Target jumlah peserta belum realistis.');

    // 2. Verify unified review notes write
    expect($project->rootReviewNotes)->toHaveCount(1);
    $unifiedNote = $project->rootReviewNotes->first();
    expect($unifiedNote->note)->toBe('Target jumlah peserta belum realistis.')
        ->and($unifiedNote->section)->toBe('Target Outcome')
        ->and($unifiedNote->status)->toBe(ReviewNoteStatus::OPEN)
        ->and($unifiedNote->type)->toBe(ReviewNoteType::REVISION_REJECT)
        ->and($unifiedNote->user_id)->toBe($ku->id);
});

it('automatically resolves open review notes when project is approved', function () {
    $ku = User::create([
        'name' => 'Kepala Unit SD',
        'email' => 'ku_sd@example.com',
        'password' => bcrypt('password'),
    ]);

    $org = Organization::create(['nama_organization' => 'SD']);
    $tp = TahunPelajaran::create(['nama_tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $project = ProgramKerja::create([
        'nama_program_kerja' => 'Study Tour SD',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAJUKAN->value,
    ]);

    // Tambah review note
    $project->addReviewNote(
        note: 'Perbaiki estimasi biaya bus.',
        type: ReviewNoteType::REVISION_REJECT,
        section: 'Anggaran',
        userId: $ku->id
    );

    expect($project->hasUnresolvedReviewNotes())->toBeTrue();

    // Kepala Unit approves project
    $updater = app(ProgramKerjaStatusUpdater::class);
    $updater->update(
        record: $project,
        toStatus: StatusApproval::DIAPPROVE_KEPALA_UNIT,
        actor: $ku
    );

    // Review notes should now be auto-resolved!
    expect($project->fresh()->hasUnresolvedReviewNotes())->toBeFalse()
        ->and($project->rootReviewNotes->first()->status)->toBe(ReviewNoteStatus::RESOLVED);
});

it('renders UnifiedNotificationCenter livewire component without errors', function () {
    $reviewer = User::create([
        'name' => 'PLH Executive',
        'email' => 'plh_notif@example.com',
        'password' => bcrypt('password'),
    ]);
    Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);
    $reviewer->assignRole('PLH');

    $pic = User::create([
        'name' => 'PIC Notif',
        'email' => 'pic_notif@example.com',
        'password' => bcrypt('password'),
    ]);

    $org = Organization::create(['nama_organization' => 'SMP']);
    $tp = TahunPelajaran::create(['nama_tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $project = ProgramKerja::create([
        'nama_program_kerja' => 'LDKS SMP',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAJUKAN_KE_PLH->value,
    ]);

    // Reviewer gives note
    $note = $project->addReviewNote(
        note: 'Perlu revisi rundown acara hari kedua.',
        type: ReviewNoteType::REVISION_REJECT,
        userId: $reviewer->id
    );

    // PIC replies
    $reply = $project->addReply($note, 'Rundown hari kedua sudah dimajukan 1 jam.', userId: $pic->id);

    // Test livewire as Reviewer
    $this->actingAs($reviewer);

    Livewire::test(\App\Livewire\Topbar\UnifiedNotificationCenter::class)
        ->assertSee('Rundown hari kedua sudah dimajukan 1 jam.')
        ->call('markAsRead', $reply->id)
        ->assertHasNoErrors();

    expect($reply->fresh()->is_unread)->toBeFalse();
});

beforeEach(require __DIR__.'/../../Fixtures/EventTambahanNotificationSchema.php');
