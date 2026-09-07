<?php

use App\Enums\ReviewNoteStatus;
use App\Enums\ReviewNoteType;
use App\Models\ProgramKerja;
use App\Models\ReviewNote;
use App\Models\User;
use App\Services\ReviewNotes\ReviewNoteService;
use App\Traits\HasReviewNotes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

uses(Tests\TestCase::class);

class DummyNotableModel extends Model
{
    use HasReviewNotes;

    protected $table = 'dummy_notables';
    protected $guarded = [];
}

beforeEach(function () {
    Model::unguard();

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('dummy_notables')) {
        Schema::create('dummy_notables', function (Blueprint $table) {
            $table->id();
            $table->string('name');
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

it('can create a root review note and verify its relationships and casts', function () {
    $user = User::create([
        'name' => 'Kepala Unit',
        'email' => 'ku@example.com',
        'password' => bcrypt('password'),
    ]);

    $dummy = DummyNotableModel::create(['name' => 'Project A']);

    $service = app(ReviewNoteService::class);
    $note = $service->createNote(
        notable: $dummy,
        note: 'Mohon perbaiki latar belakang kebutuhan.',
        type: ReviewNoteType::REVISION_REJECT,
        section: 'latar_belakang',
        userId: $user->id,
        attachments: ['ref' => 'doc.pdf']
    );

    expect($note)->toBeInstanceOf(ReviewNote::class)
        ->and($note->isRoot())->toBeTrue()
        ->and($note->isReply())->toBeFalse()
        ->and($note->type)->toBe(ReviewNoteType::REVISION_REJECT)
        ->and($note->status)->toBe(ReviewNoteStatus::OPEN)
        ->and($note->section)->toBe('latar_belakang')
        ->and($note->attachments)->toBe(['ref' => 'doc.pdf'])
        ->and($note->user_id)->toBe($user->id)
        ->and($note->notable->id)->toBe($dummy->id);

    expect($dummy->reviewNotes)->toHaveCount(1)
        ->and($dummy->rootReviewNotes)->toHaveCount(1)
        ->and($dummy->hasUnresolvedReviewNotes())->toBeTrue()
        ->and($dummy->hasUnresolvedReviewNotes('latar_belakang'))->toBeTrue()
        ->and($dummy->hasUnresolvedReviewNotes('anggaran'))->toBeFalse();
});

it('can create replies in a thread and verify hierarchy and scopes', function () {
    $reviewer = User::create([
        'name' => 'Kepala Unit',
        'email' => 'ku2@example.com',
        'password' => bcrypt('password'),
    ]);

    $pic = User::create([
        'name' => 'PIC Project',
        'email' => 'pic@example.com',
        'password' => bcrypt('password'),
    ]);

    $dummy = DummyNotableModel::create(['name' => 'Project B']);

    $rootNote = $dummy->addReviewNote(
        note: 'Harga item terlalu tinggi.',
        type: ReviewNoteType::ITEM_CRITIQUE,
        section: 'anggaran',
        userId: $reviewer->id
    );

    $replyNote = $dummy->addReply(
        parentNote: $rootNote,
        replyNote: 'Sudah disesuaikan sesuai harga pasar terbaru.',
        userId: $pic->id
    );

    expect($replyNote->isReply())->toBeTrue()
        ->and($replyNote->isRoot())->toBeFalse()
        ->and($replyNote->parent_id)->toBe($rootNote->id)
        ->and($replyNote->section)->toBe('anggaran')
        ->and($replyNote->type)->toBe(ReviewNoteType::ITEM_CRITIQUE);

    // Root notes count should be 1, total notes count should be 2
    expect($dummy->rootReviewNotes()->count())->toBe(1)
        ->and($dummy->reviewNotes()->count())->toBe(2);

    // Check parent relationship and replies relationship
    expect($rootNote->replies()->count())->toBe(1)
        ->and($rootNote->replies->first()->id)->toBe($replyNote->id)
        ->and($replyNote->parent->id)->toBe($rootNote->id);
});

it('can resolve a note manually and auto-resolve on approval', function () {
    $user = User::create([
        'name' => 'Reviewer',
        'email' => 'rev@example.com',
        'password' => bcrypt('password'),
    ]);

    $dummy = DummyNotableModel::create(['name' => 'Project C']);

    $note1 = $dummy->addReviewNote(note: 'Catatan 1', userId: $user->id);
    $note2 = $dummy->addReviewNote(note: 'Catatan 2', userId: $user->id);

    $service = app(ReviewNoteService::class);

    // Manually resolve note 1
    $service->resolveNote($note1);
    expect($note1->fresh()->status)->toBe(ReviewNoteStatus::RESOLVED)
        ->and($note2->fresh()->status)->toBe(ReviewNoteStatus::OPEN)
        ->and($dummy->hasUnresolvedReviewNotes())->toBeTrue();

    // Auto-resolve on approval of notable entity
    $updatedCount = $service->autoResolveOnApproval($dummy);

    expect($updatedCount)->toBe(1)
        ->and($note2->fresh()->status)->toBe(ReviewNoteStatus::RESOLVED)
        ->and($dummy->hasUnresolvedReviewNotes())->toBeFalse();
});

it('counts unread notes accurately for the reviewer', function () {
    $reviewer = User::create([
        'name' => 'Reviewer 2',
        'email' => 'rev2@example.com',
        'password' => bcrypt('password'),
    ]);

    $pic = User::create([
        'name' => 'PIC 2',
        'email' => 'pic2@example.com',
        'password' => bcrypt('password'),
    ]);

    $dummy = DummyNotableModel::create(['name' => 'Project D']);

    $rootNote = $dummy->addReviewNote(note: 'Koreksi jadwal', userId: $reviewer->id);

    $service = app(ReviewNoteService::class);

    // PIC has not replied yet, unread replies for reviewer is 0
    expect($service->getUnreadNotesCountForUser($reviewer))->toBe(0);

    // PIC replies
    $reply = $dummy->addReply($rootNote, 'Jadwal sudah digeser', userId: $pic->id);

    // Reviewer should have 1 unread reply
    expect($service->getUnreadNotesCountForUser($reviewer))->toBe(1);

    // Reviewer marks as read
    $service->markAsRead($reply);
    expect($service->getUnreadNotesCountForUser($reviewer))->toBe(0);
});
