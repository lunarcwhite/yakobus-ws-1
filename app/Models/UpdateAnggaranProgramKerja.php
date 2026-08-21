<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UpdateAnggaranProgramKerja extends Model
{
    protected $table = 'update_anggaran_program_kerja';

    protected $fillable = [
        'id_anggaran_program_kerja',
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
        'id_tgl_event',
        'id_sumber_dana',
        'total_budget_line'
    ];

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));

        static::creating(function ($model) {
            $model->calculateTotalBudget();
        });

        static::updating(function ($model) {
            $model->calculateTotalBudget();
        });

        static::saving(function ($model) {
            $model->calculateTotalBudget();
        });

        static::saved(function ($model) {
            if ($model->id_program_kerja) {
                if ($model->programKerja && $model->programKerja->id_organization) {
                    \App\Utils\Cache\CacheStd::clearProgramKerjaCache(
                        $model->programKerja->id_organization,
                        $model->programKerja->id_tahun_pelajaran
                    );
                }
            }
        });

        static::deleted(function ($model) {
            if ($model->id_program_kerja) {
                if ($model->programKerja && $model->programKerja->id_organization) {
                    \App\Utils\Cache\CacheStd::clearProgramKerjaCache(
                        $model->programKerja->id_organization,
                        $model->programKerja->id_tahun_pelajaran
                    );
                }
            }
        });
    }

    public function calculateTotalBudget()
    {
        $q1 = $this->q1_kuantitas ?? 1;
        $q2 = $this->q2_frekuensi ?? 1;
        $q3 = $this->q3_volume ?? 1;
        $harga = $this->harga_satuan ?? 0;

        $this->total_budget_line = $q1 * $q2 * $q3 * $harga;
    }

    public function satuanKuantitas()
    {
        return $this->belongsTo(SatuanKuantitas::class, 'id_satuan_kuantitas');
    }

    public function satuanVolume()
    {
        return $this->belongsTo(SatuanVolume::class, 'id_satuan_volume');
    }

    public function satuanFrekuensi()
    {
        return $this->belongsTo(SatuanFrekuensi::class, 'id_satuan_frekuensi');
    }

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function anggaranProgramKerja()
    {
        return $this->belongsTo(AnggaranProgramKerja::class, 'id_anggaran_program_kerja');
    }

    public function itemAnggaran()
    {
        return $this->belongsTo(ItemAnggaran::class, 'id_item_anggaran');
    }

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tgl_event', 'id');
    }

    public function sumberDana()
    {
        return $this->belongsTo(SumberDana::class, 'id_sumber_dana', 'id');
    }
}
