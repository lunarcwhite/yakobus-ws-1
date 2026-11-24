<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnggaranProgramKerja extends Model
{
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
        'total_budget_line',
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

    public function getTotalBudgetLineAttribute($value): float
    {
        if ($value !== null && is_numeric($value)) {
            return (float) $value;
        }

        $q1 = (float) ($this->attributes['q1_kuantitas'] ?? 1);
        $q2 = (float) ($this->attributes['q2_frekuensi'] ?? 1);
        $q3 = (float) ($this->attributes['q3_volume'] ?? 1);
        $harga = (float) ($this->attributes['harga_satuan'] ?? 0);

        return (float) ($q1 * $q2 * $q3 * $harga);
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
