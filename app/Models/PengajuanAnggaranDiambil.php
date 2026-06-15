<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanAnggaranDiambil extends Model
{
    protected $table = 'pengajuan_anggaran_diambil';

    protected $fillable = [
        'id_pengajuan_pencairan_anggaran',
        'tanggal_diambil',
        'nama_yang_mengambil',
        'no_kwitansi',
        'jumlah_anggaran_yang_diambil',
        'keterangan',
    ];

    public function pengajuanPencairanAnggaran()
    {
        return $this->belongsTo(PengajuanPencairanAnggaran::class, 'id_pengajuan_pencairan_anggaran');
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->no_kwitansi)) {
                $model->no_kwitansi = \App\Utils\Kwitansi\KwitansiGenerator::generateForDiambil($model);
            }
        });

        static::saving(function ($model) {
            if (empty($model->no_kwitansi)) {
                $model->no_kwitansi = \App\Utils\Kwitansi\KwitansiGenerator::generateForDiambil($model);
            }
        });
    }
}
