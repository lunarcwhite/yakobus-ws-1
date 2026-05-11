<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IfJenisPengajuanPencairanAnggaranIsTransfer extends Model
{
    protected $table = 'transfer_pencairan_anggaran';

    protected $fillable = [
        'id_pencairan_anggaran',
        'nama_bank',
        'atas_nama',
        'no_rekening',
    ];

    public function pengajuanPencairanAnggaran()
    {
        return $this->belongsTo(PengajuanPencairanAnggaran::class, 'id_pencairan_anggaran', 'id');
    }

    public function pengajuanAnggaranTransfer()
    {
        return $this->hasOne(PengajuanAnggaranTransfer::class, 'id_transfer_pencairan_anggaran', 'id');
    }
}
