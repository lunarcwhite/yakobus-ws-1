<?php

use App\Enums\ReviewNoteStatus;
use App\Enums\ReviewNoteType;
use App\Enums\StatusApprovalProposal;
use App\Models\ApprovalLpj;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\ReviewNote;
use App\Models\User;
use App\Services\Notification\NotificationHubService;
use App\Services\ReviewNotes\ReviewNoteService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Cache::flush();
    \Illuminate\Database\Eloquent\Model::unguard();

    if (! Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->nullable();
            $table->string('nama_organization_full')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
            $table->unique(['id_user', 'id_organization']);
        });
    }

    if (! Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (! Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->string('nama_kelas')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('siswas')) {
        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_kerja');
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('status_approval')->nullable();
            $table->string('status_input_project')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kegiatan')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->integer('is_active')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->timestamp('lpj_submitted_at')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('approval_lpj')) {
        Schema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->integer('status_approved')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('aktor')) {
        Schema::create('aktor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->unsignedBigInteger('id_employee');
            $table->unsignedBigInteger('id_peran');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('peran')) {
        Schema::create('peran', function (Blueprint $table) {
            $table->id();
            $table->string('peran')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('review_notes')) {
        Schema::create('review_notes', function (Blueprint $table) {
            $table->id();
            $table->string('notable_type');
            $table->unsignedBigInteger('notable_id');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('section')->nullable();
            $table->string('type')->default('revision_reject');
            $table->string('status')->default('open');
            $table->boolean('is_unread')->default(true);
            $table->text('note');
            $table->text('attachments')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });
    }

    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC_EVENT', 'guard_name' => 'web']);

    \App\Models\Peran::firstOrCreate(['peran' => 'PIC Project']);
});

function createLpjCatatanFixture(): array
{
    return \Illuminate\Database\Eloquent\Model::withoutEvents(function () {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);

    $reviewer = User::factory()->create();
    $reviewer->assignRole('KEPALA_UNIT');
    $reviewer->organizations()->attach($org->id);

    $picUser = User::factory()->create();
    $picUser->assignRole('PIC');
    $picUser->organizations()->attach($org->id);

    $emp = \App\Models\Employee::create(['nama' => 'Dedi PIC', 'user_id' => $picUser->id]);

    $pk = ProgramKerja::create(['nama_program_kerja' => 'Proker Literasi', 'id_organization' => $org->id]);

    $kegiatan = \App\Models\TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Festival Literasi Sekolah',
        'id_program_kerja' => $pk->id,
        'id_employee' => $emp->id,
    ]);

    $freq = \App\Models\TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'id_employee' => $emp->id,
        'lpj_submitted_at' => now()->subDay(),
    ]);

    $lpj = ApprovalLpj::create([
        'id_tgl_frekuensi' => $freq->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN,
    ]);

    return compact('org', 'reviewer', 'picUser', 'emp', 'pk', 'kegiatan', 'freq', 'lpj');
    });
}

test('catatan lpj umum tidak mengubah status approval maupun catatan reject', function () {
    ['reviewer' => $reviewer, 'lpj' => $lpj] = createLpjCatatanFixture();

    $note = app(ReviewNoteService::class)->createNote(
        notable: $lpj,
        note: 'Lengkapi foto dokumentasi panggung utama.',
        type: ReviewNoteType::GENERAL_NOTE,
        section: 'lpj',
        userId: $reviewer->id,
    );

    expect($note->type)->toBe(ReviewNoteType::GENERAL_NOTE)
        ->and($note->status)->toBe(ReviewNoteStatus::OPEN);

    $lpj->refresh();

    expect($lpj->status_approved)->toBe(StatusApprovalProposal::DIAJUKAN)
        ->and($lpj->catatan)->toBeNull();
});

test('catatan lpj muncul di pusat notifikasi pic sebagai revisi terbuka dengan tautan view-lpj', function () {
    ['reviewer' => $reviewer, 'picUser' => $picUser, 'freq' => $freq, 'lpj' => $lpj] = createLpjCatatanFixture();

    app(ReviewNoteService::class)->createNote(
        notable: $lpj,
        note: 'Lengkapi foto dokumentasi panggung utama.',
        type: ReviewNoteType::GENERAL_NOTE,
        section: 'lpj',
        userId: $reviewer->id,
    );

    $items = app(NotificationHubService::class)->getReviewItems($picUser);
    $catatan = $items->first(fn ($item) => str_starts_with((string) ($item['id'] ?? ''), 'review-note-pending-'));

    expect($catatan)->not->toBeNull()
        ->and($catatan['category'])->toBe('review')
        ->and($catatan['title'])->toContain('Festival Literasi Sekolah')
        ->and($catatan['subtitle'])->toContain('Lengkapi foto dokumentasi')
        ->and($catatan['url'])->toContain((string) $freq->id);
});

test('halaman view-lpj menampilkan section catatan lpj saat catatan ada', function () {
    ['freq' => $freq, 'lpj' => $lpj, 'reviewer' => $reviewer] = createLpjCatatanFixture();

    $findSection = function ($record) {
        $page = new \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewLpj();
        $schema = $page->infolist(\Filament\Schemas\Schema::make($page)->record($record));

        return collect($schema->getComponents(withHidden: true))->first(
            fn ($c) => method_exists($c, 'getHeading') && $c->getHeading() === 'Catatan LPJ dari Reviewer'
        );
    };

    expect($findSection($freq))->not->toBeNull()
        ->and($findSection($freq)->isVisible())->toBeFalse();

    app(ReviewNoteService::class)->createNote(
        notable: $lpj,
        note: 'Catatan tampil di halaman LPJ.',
        type: ReviewNoteType::GENERAL_NOTE,
        section: 'lpj',
        userId: $reviewer->id,
    );

    $section = $findSection($freq->refresh());
    expect($section->isVisible())->toBeTrue();

    $entry = collect($section->getChildComponents())->first(
        fn ($c) => method_exists($c, 'getName') && $c->getName() === 'lpj_review_notes'
    );
    expect($entry)->not->toBeNull();
    expect($entry->getViewData()['notes']->pluck('note')->all())->toContain('Catatan tampil di halaman LPJ.');
});

test('pic menandai catatan selesai hingga notifikasi hilang tanpa ubah status', function () {
    ['freq' => $freq, 'lpj' => $lpj, 'reviewer' => $reviewer, 'picUser' => $picUser] = createLpjCatatanFixture();

    $note = app(ReviewNoteService::class)->createNote(
        notable: $lpj,
        note: 'Lengkapi foto dokumentasi panggung utama.',
        type: ReviewNoteType::GENERAL_NOTE,
        section: 'lpj',
        userId: $reviewer->id,
    );

    $resolver = app(\App\Services\Lpj\LpjCatatanResolver::class);

    expect($resolver->canResolve($picUser, $freq))->toBeTrue();

    $pendingBefore = app(NotificationHubService::class)->getReviewItems($picUser);
    expect($pendingBefore->first(fn ($item) => str_starts_with((string) ($item['id'] ?? ''), 'review-note-pending-')))->not->toBeNull();

    expect($resolver->resolve($picUser, $freq))->toBe(1);

    expect($note->fresh()->status)->toBe(ReviewNoteStatus::RESOLVED);

    $pendingAfter = app(NotificationHubService::class)->getReviewItems($picUser);
    expect($pendingAfter->first(fn ($item) => str_starts_with((string) ($item['id'] ?? ''), 'review-note-pending-')))->toBeNull();

    $lpj->refresh();
    expect($lpj->status_approved)->toBe(StatusApprovalProposal::DIAJUKAN)
        ->and($lpj->catatan)->toBeNull();
});

test('pic unit lain tidak bisa menandai catatan selesai', function () {
    ['freq' => $freq, 'lpj' => $lpj, 'reviewer' => $reviewer, 'picUser' => $picUser] = createLpjCatatanFixture();

    app(ReviewNoteService::class)->createNote(
        notable: $lpj,
        note: 'Catatan internal unit SMA.',
        type: ReviewNoteType::GENERAL_NOTE,
        section: 'lpj',
        userId: $reviewer->id,
    );

    $otherOrg = Organization::create(['nama_organization' => 'Unit SMP']);
    $otherPic = User::factory()->create();
    $otherPic->assignRole('PIC');
    $otherPic->organizations()->attach($otherOrg->id);
    \Illuminate\Database\Eloquent\Model::withoutEvents(
        fn () => \App\Models\Employee::create(['nama' => 'PIC Lain', 'user_id' => $otherPic->id])
    );

    $resolver = app(\App\Services\Lpj\LpjCatatanResolver::class);

    expect($resolver->canResolve($otherPic, $freq))->toBeFalse()
        ->and($resolver->resolve($otherPic, $freq))->toBe(0);

    $pending = app(NotificationHubService::class)->getReviewItems($picUser);
    expect($pending->first(fn ($item) => str_starts_with((string) ($item['id'] ?? ''), 'review-note-pending-')))->not->toBeNull();
});

test('pic event yang ditugaskan via kegiatan induk bisa menandai selesai', function () {
    ['freq' => $freq, 'kegiatan' => $kegiatan, 'lpj' => $lpj, 'reviewer' => $reviewer] = createLpjCatatanFixture();

    $picEventUser = User::factory()->create();
    $picEventUser->assignRole('PIC_EVENT');

    $emp = \Illuminate\Database\Eloquent\Model::withoutEvents(
        fn () => \App\Models\Employee::create(['nama' => 'PIC Event', 'user_id' => $picEventUser->id])
    );

    \Illuminate\Database\Eloquent\Model::withoutEvents(function () use ($freq, $kegiatan, $emp) {
        $freq->update(['id_employee' => null]);
        $kegiatan->update(['id_employee' => $emp->id]);
    });

    app(ReviewNoteService::class)->createNote(
        notable: $lpj,
        note: 'Catatan untuk PIC Event.',
        type: ReviewNoteType::GENERAL_NOTE,
        section: 'lpj',
        userId: $reviewer->id,
    );

    $resolver = app(\App\Services\Lpj\LpjCatatanResolver::class);

    expect($resolver->canResolve($picEventUser, $freq->refresh()))->toBeTrue()
        ->and($resolver->resolve($picEventUser, $freq->refresh()))->toBe(1);
});

test('riwayat catatan kosong untuk record null dan lpj tanpa catatan', function () {
    $resolver = app(\App\Services\Lpj\LpjCatatanResolver::class);

    expect($resolver->history(null))->toBeEmpty();

    ['lpj' => $lpj] = createLpjCatatanFixture();

    expect($resolver->history($lpj))->toBeEmpty();
});

test('riwayat menampilkan seluruh catatan root terbaru dulu beserta balasan', function () {
    ['lpj' => $lpj, 'reviewer' => $reviewer] = createLpjCatatanFixture();

    $lama = app(ReviewNoteService::class)->createNote(
        notable: $lpj,
        note: 'Catatan lama.',
        type: ReviewNoteType::GENERAL_NOTE,
        section: 'lpj',
        userId: $reviewer->id,
    );

    $baru = app(ReviewNoteService::class)->createNote(
        notable: $lpj,
        note: 'Catatan revisi wajib.',
        type: ReviewNoteType::REVISION_REJECT,
        userId: $reviewer->id,
    );

    \Illuminate\Database\Eloquent\Model::withoutEvents(
        fn () => $lama->update(['created_at' => now()->subMinute(), 'updated_at' => now()->subMinute()])
    );

    app(ReviewNoteService::class)->createReply(parentNote: $baru, replyNote: 'Siap diperbaiki.', userId: $reviewer->id);

    $history = app(\App\Services\Lpj\LpjCatatanResolver::class)->history($lpj);

    expect($history)->toHaveCount(2)
        ->and($history->first()->id)->toBe($baru->id)
        ->and($history->first()->replies)->toHaveCount(1)
        ->and($history->last()->id)->toBe($lama->id);
});

test('catatan lpj tidak bocor ke pic unit lain', function () {
    ['reviewer' => $reviewer, 'lpj' => $lpj] = createLpjCatatanFixture();

    app(ReviewNoteService::class)->createNote(
        notable: $lpj,
        note: 'Catatan internal unit SMA.',
        type: ReviewNoteType::GENERAL_NOTE,
        section: 'lpj',
        userId: $reviewer->id,
    );

    $otherOrg = Organization::create(['nama_organization' => 'Unit SMP']);
    $otherPic = User::factory()->create();
    $otherPic->assignRole('PIC');
    $otherPic->organizations()->attach($otherOrg->id);
    \Illuminate\Database\Eloquent\Model::withoutEvents(
        fn () => \App\Models\Employee::create(['nama' => 'PIC Lain', 'user_id' => $otherPic->id])
    );

    $items = app(NotificationHubService::class)->getReviewItems($otherPic);

    expect($items->first(fn ($item) => str_starts_with((string) ($item['id'] ?? ''), 'review-note-pending-')))->toBeNull();
    expect(ReviewNote::count())->toBe(1);
});
