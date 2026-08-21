<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class OutputOutcome extends Model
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

    protected $table = 'output_outcome';

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('outcome.programKerja'));
    }

    protected $fillable = ['id_outcome', 'output_outcome', 'target', 'keterangan'];

    protected function outputKunci(): Attribute
    {
        return Attribute::get(fn() => "{$this->target} - {$this->output_outcome}");
    }

    public function outcome()
    {
        return $this->belongsTo(Outcome::class, 'id_outcome');
    }

    /**
     * Get all of the comments for the OutputOutcome
     */
    public function daftarMateri(): HasMany
    {
        return $this->hasMany(DaftarMateri::class, 'id_output_outcome', 'id');
    }

    public function kegiatanOutputKunci()
    {
        return $this->hasMany(KegiatanOutputKunci::class, 'id_output_outcome', 'id');
    }
}
