<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class AnggaranProgramKerja extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->subject_id = $this->id_program_kerja;
        $activity->subject_type = ProgramKerja::class;
        $properties = $activity->properties;
        $attributes = $properties['attributes'] ?? [];
        $old = $properties['old'] ?? [];
        $replacements = [
            'id_item_anggaran' => [
                'model' => ItemAnggaran::class,
                'column' => 'nama_item_anggaran',
                'label' => 'Budget Item',
            ],
            'id_satuan_kuantitas' => [
                'model' => SatuanKuantitas::class,
                'column' => 'satuan_kuantitas',
                'label' => 'Satuan Kuantitas',
            ],
            'id_satuan_frekuensi' => [
                'model' => SatuanFrekuensi::class,
                'column' => 'satuan_frekuensi',
                'label' => 'Tujuan Strategis',
            ],
            'id_satuan_volume' => [
                'model' => SatuanVolume::class,
                'column' => 'satuan_volume',
                'label' => 'Satuan Volume',
            ],
            'id_tanggal_pelaksanaan_kegiatan' => [
                'model' => TanggalPelaksanaanKegiatan::class,
                'column' => 'nama_kegiatan',
                'label' => 'Nama event',
            ],

            'id_sumber_dana' => [
                'model' => SumberDana::class,
                'column' => 'sumber_dana',
                'label' => 'Sumber dana',
            ],

        ];

        foreach ($replacements as $foreignKey => $config) {

            if (array_key_exists($foreignKey, $attributes)) {

                $newId = $attributes[$foreignKey];
                $newModel = $newId ? $config['model']::find($newId) : null;
                $newValText = $newModel ? $newModel->{$config['column']} : '-';

                $attributes[$config['label']] = $newValText;

                unset($attributes[$foreignKey]);

                if (isset($old[$foreignKey])) {
                    $oldId = $old[$foreignKey];
                    $oldModel = $oldId ? $config['model']::find($oldId) : null;
                    $oldValText = $oldModel ? $oldModel->{$config['column']} : '-';

                    $old[$config['label']] = $oldValText;

                    unset($old[$foreignKey]);
                }
            }
        }

        // 3. Put the modified arrays back into the activity properties
        $activity->properties = collect([
            'attributes' => $attributes,
            'old' => $old,
            'section' => 'Budget project',
        ]);
    }

    protected $table = 'anggaran_program_kerja';

    protected $fillable = [
        'id_program_kerja',
        'id_item_anggaran',
        'keterangan',
        'q1_kuantitas',
        'id_satuan_kuantitas',
        'q2_frekuensi',
        'id_satuan_frekuensi',
        'q3_volume',
        'id_satuan_volume',
        'harga_satuan',
        'id_tanggal_pelaksanaan_kegiatan',
        'id_sumber_dana',
        'input_phase',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));

        static::saving(function ($model) {
            $q1 = $model->q1_kuantitas ?? 1;
            $q2 = $model->q2_frekuensi ?? 1;
            $q3 = $model->q3_volume ?? 1;
            $harga = $model->harga_satuan ?? 0;

            $model->total_budget_line = $q1 * $q2 * $q3 * $harga;
        });

        static::saved(function ($model) {
            if ($model->id_program_kerja) {
                \App\Utils\Cache\CacheStd::forgetById('program_kerja', $model->id_program_kerja, 'schedule_conflicts');
                \App\Utils\Cache\CacheStd::forgetById('program_kerja', $model->id_program_kerja, 'overlap_date');
                
                if ($model->programKerja && $model->programKerja->id_organization) {
                    \App\Utils\Cache\CacheStd::clearProgramKerjaCache(
                        $model->programKerja->id_organization,
                        $model->programKerja->id_tahun_pelajaran
                    );
                    \App\Models\Organization::recalculateAnggaranEventPesertaDidikFor((int) $model->programKerja->id_organization);
                }
            }
        });

        static::deleted(function ($model) {
            if ($model->id_program_kerja) {
                \App\Utils\Cache\CacheStd::forgetById('program_kerja', $model->id_program_kerja, 'schedule_conflicts');
                \App\Utils\Cache\CacheStd::forgetById('program_kerja', $model->id_program_kerja, 'overlap_date');
                
                if ($model->programKerja && $model->programKerja->id_organization) {
                    \App\Utils\Cache\CacheStd::clearProgramKerjaCache(
                        $model->programKerja->id_organization,
                        $model->programKerja->id_tahun_pelajaran
                    );
                    \App\Models\Organization::recalculateAnggaranEventPesertaDidikFor((int) $model->programKerja->id_organization);
                }
            }
        });
    }

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function itemAnggaran()
    {
        return $this->belongsTo(ItemAnggaran::class, 'id_item_anggaran');
    }

    public function satuanKuantitas()
    {
        return $this->belongsTo(SatuanKuantitas::class, 'id_satuan_kuantitas');
    }

    public function satuanFrekuensi()
    {
        return $this->belongsTo(SatuanFrekuensi::class, 'id_satuan_frekuensi');
    }

    public function satuanVolume()
    {
        return $this->belongsTo(SatuanVolume::class, 'id_satuan_volume');
    }

    public function updateAnggaranProgramKerja()
    {
        return $this->hasOne(UpdateAnggaranProgramKerja::class, 'id_anggaran_program_kerja', 'id');
    }

    /**
     * Get the user that owns the AnggaranProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }

    public function sumberDana()
    {
        return $this->belongsTo(SumberDana::class, 'id_sumber_dana', 'id');
    }

    public function kebutuhanAnggaran()
    {
        return $this->hasMany(KebutuhanAnggaran::class, 'id_anggaran_program_kerja');
    }

    public function catatanAnggaran()
    {
        return $this->hasMany(CatatanAnggaran::class, 'id_anggaran_program_kerja');
    }

    public function honorNonEkskurs()
    {
        return $this->hasMany(HonorNonEkskur::class, 'id_anggaran_program_kerja');
    }

    public function rincianItemPencairanAnggarans()
    {
        return $this->hasMany(RincianItemPencairanAnggaran::class, 'id_anggaran');
    }
}
