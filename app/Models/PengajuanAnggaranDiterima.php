<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanAnggaranDiterima extends Model
{
    protected $table = 'pengajuan_anggaran_diterima';

    protected $fillable = [
        'id_pengajuan_pencairan_anggaran',
        'tanggal_cek',
        'no_cek',
        'no_kwitansi',
        'print',
    ];

    public function pengajuanPencairanAnggaran()
    {
        return $this->belongsTo(PengajuanPencairanAnggaran::class, 'id_pengajuan_pencairan_anggaran', 'id');
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->no_kwitansi)) {
                $model->no_kwitansi = \App\Utils\Kwitansi\KwitansiGenerator::generateForDiterima($model);
            }
        });

        static::saving(function ($model) {
            if (empty($model->no_kwitansi)) {
                $model->no_kwitansi = \App\Utils\Kwitansi\KwitansiGenerator::generateForDiterima($model);
            }
        });
    }
}
