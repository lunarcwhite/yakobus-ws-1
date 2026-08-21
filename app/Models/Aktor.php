<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class Aktor extends Model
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
        $activity->subject_id = $this->id_program_kerja;
        $activity->subject_type = ProgramKerja::class;

        $properties = $activity->properties;
        $attributes = $properties['attributes'] ?? [];
        $old = $properties['old'] ?? [];

        $replacements = [
            'id_employee' => [
                'model' => Employee::class,
                'column' => 'nama',
                'label' => 'Pegawai',
            ],
            'id_darci' => [
                'model' => Darci::class,
                'column' => 'darci',
                'label' => 'RACI',
            ],
            'id_peran' => [
                'model' => Peran::class,
                'column' => 'peran',
                'label' => 'Peran',
            ],
        ];

        foreach ($replacements as $foreignKey => $config) {

            if (array_key_exists($foreignKey, $attributes)) {
                $foundModel = $config['model']::find($attributes[$foreignKey]);
                $attributes[$config['label']] = $foundModel ? $foundModel->{$config['column']} : '-';
                unset($attributes[$foreignKey]);
            }

            if (isset($old[$foreignKey])) {
                $foundModel = $config['model']::find($old[$foreignKey]);
                $old[$config['label']] = $foundModel ? $foundModel->{$config['column']} : '-';
                unset($old[$foreignKey]);
            }
        }

        $activity->properties = collect([
            'attributes' => $attributes,
            'old' => $old,
            'section' => 'Raci',
        ]);
    }

    protected $table = 'aktor';

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));
    }

    protected $fillable = [
        'id_program_kerja',
        'id_employee',
        'id_darci',
        'id_peran',
        'unit_bagian_terkait',
        'keterangan',
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee');
    }

    public function darci()
    {
        return $this->belongsTo(Darci::class, 'id_darci');
    }

    public function peran()
    {
        return $this->belongsTo(Peran::class, 'id_peran');
    }
}
