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

    public function pengajuan_anggaran_diambil()
    {
        return $this->hasOne(PengajuanAnggaranDiambil::class, 'id_pengajuan_anggaran_diterima');
    }
}
