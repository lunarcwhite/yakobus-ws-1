<?php

namespace App\Traits;

use App\Enums\ReviewNoteStatus;
use App\Enums\ReviewNoteType;
use App\Models\ReviewNote;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasReviewNotes
{
    /**
     * Seluruh review notes (baik root maupun balasan).
     */
    public function reviewNotes(): MorphMany
    {
        return $this->morphMany(ReviewNote::class, 'notable');
    }

    /**
     * Catatan utama (root notes) yang bukan merupakan balasan.
     */
    public function rootReviewNotes(): MorphMany
    {
        return $this->morphMany(ReviewNote::class, 'notable')
            ->whereNull('parent_id')
            ->orderBy('created_at', 'desc');
    }

    /**
     * Catatan utama yang masih aktif (OPEN).
     */
    public function activeReviewNotes(): MorphMany
    {
        return $this->rootReviewNotes()
            ->where('status', ReviewNoteStatus::OPEN);
    }

    /**
     * Menambahkan catatan review baru (root note).
     */
    public function addReviewNote(
        string $note,
        ReviewNoteType|string $type = ReviewNoteType::REVISION_REJECT,
        ?string $section = null,
        ?int $userId = null,
        ?array $attachments = null
    ): ReviewNote {
        $userId ??= auth()->id();

        if (is_string($type)) {
            $type = ReviewNoteType::tryFrom($type) ?? ReviewNoteType::REVISION_REJECT;
        }

        return $this->reviewNotes()->create([
            'parent_id' => null,
            'section' => $section,
            'type' => $type,
            'status' => ReviewNoteStatus::OPEN,
            'is_unread' => true,
            'note' => $note,
            'attachments' => $attachments,
            'user_id' => $userId,
        ]);
    }

    /**
     * Menambahkan balasan pada catatan tertentu.
     */
    public function addReply(
        ReviewNote|int $parentNote,
        string $replyNote,
        ?int $userId = null,
        ?array $attachments = null
    ): ReviewNote {
        $parentId = $parentNote instanceof ReviewNote ? $parentNote->id : $parentNote;
        $parent = $parentNote instanceof ReviewNote ? $parentNote : ReviewNote::findOrFail($parentId);
        $userId ??= auth()->id();

        return $this->reviewNotes()->create([
            'parent_id' => $parent->id,
            'section' => $parent->section,
            'type' => $parent->type,
            'status' => $parent->status,
            'is_unread' => true,
            'note' => $replyNote,
            'attachments' => $attachments,
            'user_id' => $userId,
        ]);
    }

    /**
     * Mengubah seluruh catatan OPEN menjadi RESOLVED (misal saat diapprove).
     */
    public function resolveAllActiveReviewNotes(?string $section = null): int
    {
        if (empty($this->getKey()) || ! \Illuminate\Support\Facades\Schema::hasTable('review_notes')) {
            return 0;
        }

        $query = $this->reviewNotes()->where('status', ReviewNoteStatus::OPEN);

        if ($section !== null) {
            $query->where('section', $section);
        }

        return $query->update(['status' => ReviewNoteStatus::RESOLVED]);
    }

    /**
     * Cek apakah entitas masih memiliki catatan yang belum diselesaikan (OPEN).
     */
    public function hasUnresolvedReviewNotes(?string $section = null): bool
    {
        if (empty($this->getKey()) || ! \Illuminate\Support\Facades\Schema::hasTable('review_notes')) {
            return false;
        }

        $query = $this->activeReviewNotes();

        if ($section !== null) {
            $query->where('section', $section);
        }

        return $query->exists();
    }
}
