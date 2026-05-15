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
}
