<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class SasaranPesertaProgramKerja extends Model
{
    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('tanggalPelaksanaanKegiatan.programKerja'));

        static::saved(function ($model) {
            if ($model->tanggalPelaksanaanKegiatan && $model->tanggalPelaksanaanKegiatan->id_program_kerja) {
                $pk = \App\Models\ProgramKerja::withoutGlobalScopes()->find($model->tanggalPelaksanaanKegiatan->id_program_kerja);
                if ($pk && $pk->id_organization) {
                    \App\Models\Organization::recalculateAnggaranEventPesertaDidikFor((int) $pk->id_organization);
                }
            }
        });

        static::deleted(function ($model) {
            if ($model->tanggalPelaksanaanKegiatan && $model->tanggalPelaksanaanKegiatan->id_program_kerja) {
                $pk = \App\Models\ProgramKerja::withoutGlobalScopes()->find($model->tanggalPelaksanaanKegiatan->id_program_kerja);
                if ($pk && $pk->id_organization) {
                    \App\Models\Organization::recalculateAnggaranEventPesertaDidikFor((int) $pk->id_organization);
                }
            }
        });
    }

    protected $table = 'sasaran_peserta_program_kerja';

    protected $fillable = [
        'id_tgl_event',
        'jumlah_peserta',
        'id_jenjang',
        'id_satuan_peserta'
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tgl_event');
    }

    public function jenjang()
    {
        return $this->belongsTo(Jenjang::class, 'id_jenjang');
    }

    public function satuanPeserta()
    {
        return $this->belongsTo(SatuanPeserta::class, 'id_satuan_peserta');
    }
}
