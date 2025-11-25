<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanAnggaranDiambil extends Model
{
    protected $table = 'pengajuan_anggaran_diambil';

    protected $fillable = [
        'id_pengajuan_anggaran_diterima',
        'tanggal_diambil',
        'nama_yang_mengambil',
        'anggaran',
        'keterangan',
    ];

    public function pengajuan_anggaran_diterima()
    {
        return $this->belongsTo(PengajuanAnggaranDiterima::class, 'id_pengajuan_anggaran_diterima');
    }
}
