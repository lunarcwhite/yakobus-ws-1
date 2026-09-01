<?php

namespace App\Models;

use App\Enums\ReviewNoteStatus;
use App\Enums\ReviewNoteType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ReviewNote extends Model
{
    protected $table = 'review_notes';

    protected $fillable = [
        'notable_type',
        'notable_id',
        'parent_id',
        'section',
        'type',
        'status',
        'is_unread',
        'note',
        'attachments',
        'user_id',
    ];

    protected $casts = [
        'type' => ReviewNoteType::class,
        'status' => ReviewNoteStatus::class,
        'is_unread' => 'boolean',
        'attachments' => 'array',
    ];

    public function notable(): MorphTo
    {
        return $this->morphTo();
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ReviewNote::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(ReviewNote::class, 'parent_id')->orderBy('created_at', 'asc');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isReply(): bool
    {
        return !is_null($this->parent_id);
    }

    public function isRoot(): bool
    {
        return is_null($this->parent_id);
    }

    public function markAsResolved(): void
    {
        $this->update(['status' => ReviewNoteStatus::RESOLVED]);
    }

    public function markAsRead(): void
    {
        if ($this->is_unread) {
            $this->update(['is_unread' => false]);
        }
    }

    public function scopeRoot(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function scopeReplies(Builder $query): Builder
    {
        return $query->whereNotNull('parent_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', ReviewNoteStatus::OPEN);
    }

    public function scopeResolved(Builder $query): Builder
    {
        return $query->where('status', ReviewNoteStatus::RESOLVED);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->where('is_unread', true);
    }
}
