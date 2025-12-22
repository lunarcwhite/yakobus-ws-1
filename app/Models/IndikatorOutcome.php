<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class IndikatorOutcome extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->dontSubmitEmptyLogs()
            ->logOnlyDirty();
    }

    public function tapActivity(Activity $activity, string $eventName)
    {

        if ($this->outcome) {
            $activity->subject_id = $this->outcome->id_program_kerja;
            $activity->subject_type = ProgramKerja::class;
        }

        $activity->properties = $activity->properties->put('section', 'Outcome');
    }

    protected $fillable = [
        'id_outcome',
        'indikator_outcome',
    ];

    /**
     * Get the outcome that owns the IndikatorOutcome
     */
    public function outcome(): BelongsTo
    {
        return $this->belongsTo(Outcome::class, 'id_outcome', 'id');
    }
}
