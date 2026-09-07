<?php

use App\Enums\ReviewNoteStatus;
use App\Enums\ReviewNoteType;
use App\Models\ProgramKerja;
use App\Models\ReviewNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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
            $table->integer('status_approval')->default(0);
            $table->timestamps();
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

    if (!Schema::hasTable('balasan_revisi_program_kerja')) {
        Schema::create('balasan_revisi_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_revisi_program_kerja');
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->integer('status')->default(0);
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

it('migrates legacy revisi and balasan to review_notes and is fully idempotent', function () {
    $user = User::create([
        'name' => 'Reviewer Lama',
        'email' => 'reviewer_lama@example.com',
        'password' => bcrypt('password'),
    ]);

    $pic = User::create([
        'name' => 'PIC Lama',
        'email' => 'pic_lama@example.com',
        'password' => bcrypt('password'),
    ]);

    // Approved project -> note should become RESOLVED
    $projectApproved = DB::table('program_kerja')->insertGetId([
        'nama_program_kerja' => 'Proker Lulus',
        'status_approval' => 6, // DIAPPROVE_PLH
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $revisiId = DB::table('revisi_program_kerja')->insertGetId([
        'id_program_kerja' => $projectApproved,
        'id_user' => $user->id,
        'bagian_yang_perlu_direvisi' => 'Latar Belakang',
        'keterangan_revisi' => 'Mohon lengkapi latar belakang program.',
        'status_revisi' => 1,
        'created_at' => '2026-01-10 10:00:00',
        'updated_at' => '2026-01-10 10:00:00',
    ]);

    DB::table('balasan_revisi_program_kerja')->insert([
        'id_revisi_program_kerja' => $revisiId,
        'catatan' => 'Latar belakang sudah ditambahkan dokumen pendukung.',
        'created_by' => $pic->id,
        'status' => 0,
        'created_at' => '2026-01-11 11:00:00',
        'updated_at' => '2026-01-11 11:00:00',
    ]);

    // 1. Run migration command
    $this->artisan('review-notes:migrate-legacy --force')
        ->assertSuccessful();

    // Verify root note migrated
    $rootNote = ReviewNote::where('notable_type', ProgramKerja::class)
        ->where('notable_id', $projectApproved)
        ->whereNull('parent_id')
        ->first();

    expect($rootNote)->not->toBeNull()
        ->and($rootNote->note)->toBe('Mohon lengkapi latar belakang program.')
        ->and($rootNote->section)->toBe('Latar Belakang')
        ->and($rootNote->status)->toBe(ReviewNoteStatus::RESOLVED)
        ->and($rootNote->type)->toBe(ReviewNoteType::REVISION_REJECT)
        ->and($rootNote->user_id)->toBe($user->id);

    // Verify reply migrated and linked to parent
    $reply = ReviewNote::where('parent_id', $rootNote->id)->first();
    expect($reply)->not->toBeNull()
        ->and($reply->note)->toBe('Latar belakang sudah ditambahkan dokumen pendukung.')
        ->and($reply->user_id)->toBe($pic->id);

    // 2. Run command second time -> Idempotency test (no duplicates created)
    $this->artisan('review-notes:migrate-legacy --force')
        ->assertSuccessful();

    expect(ReviewNote::count())->toBe(2);
});
