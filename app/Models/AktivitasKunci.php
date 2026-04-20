<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class AktivitasKunci extends Model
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

        if ($this->faseProgramKerja) {
            $activity->subject_id = $this->faseProgramKerja->id_program_kerja;
            $activity->subject_type = ProgramKerja::class;
        }

        $activity->properties = $activity->properties->put('section', 'Phase project');
    }

    protected $table = 'aktivitas_kunci';

    protected $fillable = [

        'id_fase_program_kerja',
        'aktivitas_kunci',
        'output_kunci',
        'keterangan',
        'kode_aktivitas_kunci',
        'target',
        'input_phase',
    ];

    public function faseProgramKerja()
    {
        return $this->belongsTo(FaseProgramKerja::class, 'id_fase_program_kerja');
    }

    public function linimasaProgramKerja()
    {
        return $this->hasOne(LinimasaProgramKerja::class, 'id_aktivitas_kunci', 'id');
    }

    protected function outputAktivitas(): Attribute
    {
        return Attribute::get(fn() => "{$this->target} - {$this->output_kunci}");
    }

    public function linimasaByTanggal($tanggalId)
    {
        return $this->hasOne(LinimasaProgramKerja::class, 'id_aktivitas_kunci')
            ->where('id_tanggal_pelaksanaan_kegiatan', $tanggalId);
    }
}
