<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class SasaranPesertaProgramKerja extends Model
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
            'id_jenjang' => [
                'model' => Jenjang::class,
                'column' => 'jenjang',
                'label' => 'Jenjang',
            ],
            'id_satuan_peserta' => [
                'model' => SatuanPeserta::class,
                'column' => 'satuan_peserta',
                'label' => 'Satuan Peserta',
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

        // 5. Save back to properties
        $activity->properties = collect([
            'attributes' => $attributes,
            'old' => $old,
            'section' => 'Sasaran peserta', // Ensures it shows in the correct UI section
        ]);
    }

    protected $table = 'sasaran_peserta_program_kerja';

    protected $fillable = ['id_program_kerja', 'jumlah_peserta', 'id_jenjang', 'id_satuan_peserta'];

    protected $appends = ['formated_record'];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function jenjang()
    {
        return $this->belongsTo(Jenjang::class, 'id_jenjang');
    }

    public function satuanPeserta()
    {
        return $this->belongsTo(SatuanPeserta::class, 'id_satuan_peserta');
    }

    protected function formatedRecord(): Attribute
    {
        return $this
            ->map(function ($sasaran) {
                return trim(
                    $sasaran->jumlah_peserta . ' ' .
                        ($sasaran->satuanPeserta->satuan_peserta ?? '') . ' ' .
                        ($sasaran->jenjang->jenjang ?? '')
                );
            });
    }
}
