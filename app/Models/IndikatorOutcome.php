<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class IndikatorOutcome extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('outcome.programKerja'));

        static::updating(function ($record) {
            if ($record->isDirty('attachment')) {
                $oldFile = $record->getOriginal('attachment');
                if ($oldFile && Storage::disk('public')->exists($oldFile)) {
                    Storage::disk('public')->delete($oldFile);
                }
            }
        });

        static::deleted(function ($record) {
            if ($record->attachment && Storage::disk('public')->exists($record->attachment)) {
                Storage::disk('public')->delete($record->attachment);
            }
        });
    }

    protected $fillable = [
        'id_outcome',
        'indikator_outcome',
        'aktual',
        'attachment',
    ];

    /**
     * Get the outcome that owns the IndikatorOutcome
     */
    public function outcome(): BelongsTo
    {
        return $this->belongsTo(Outcome::class, 'id_outcome', 'id');
    }

    /**
     * Get outcome achievement score (100% with attachment, 50% without attachment, 0% if empty)
     */
    public function getCapaianScoreAttribute(): float
    {
        $hasAktual = !is_null($this->aktual) && trim((string)$this->aktual) !== '';
        $hasAttachment = !is_null($this->attachment) && trim((string)$this->attachment) !== '';

        if ($hasAktual && $hasAttachment) {
            return 100.0;
        } elseif ($hasAktual) {
            return 50.0;
        }
        return 0.0;
    }
}
