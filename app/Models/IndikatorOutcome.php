<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IndikatorOutcome extends Model
{
    protected $fillable = [
        'id_outcome',
        'indikator_outcome'
    ];

    /**
     * Get the outcome that owns the IndikatorOutcome
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function outcome(): BelongsTo
    {
        return $this->belongsTo(Outcome::class, 'id_outcome', 'id');
    }
}
