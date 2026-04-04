<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class ProgramOrganization extends Pivot
{
    use LogsActivity;

    protected $table = 'program_organization';

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->useLogName('program_kerja');
    }

    public function tapActivity(Activity $activity, string $eventName)
    {

        $activity->subject_id = $this->id_program_kerja;
        $activity->subject_type = ProgramKerja::class;

        $activity->event = 'updated';

        $sectionName = 'Informasi program kerja';

        if ($eventName == 'created') {
            $activity->description = 'Menambah Unit Terlibat';
        } elseif ($eventName == 'deleted') {
            $activity->description = 'Menghapus Unit Terlibat';
        }

        $properties = $activity->properties;
        $attributes = $properties['attributes'] ?? [];

        $orgName = Organization::find($this->id_organization)?->nama_organization ?? 'Unknown ID: ' . $this->id_organization;

        unset($attributes['id_organization']);
        unset($attributes['id_program_kerja']);

        $attributes['Unit Terlibat'] = $orgName;

        $activity->properties = collect([
            'attributes' => $attributes,
            'section' => $sectionName,
        ]);
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'id_organization', 'id');
    }
}
