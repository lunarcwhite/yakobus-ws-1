<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanAnggaranTransfer extends Model
{
    protected $table = 'pengajuan_anggaran_transfer';

    protected $fillable = [
        'id_transfer_pencairan_anggaran',
        'tanggal_pembayaran',
        'bank_sumber',
    ];

    public function transferPencairanAnggaran()
    {
        return $this->belongsTo(IfJenisPengajuanPencairanAnggaranIsTransfer::class, 'id_transfer_pencairan_anggaran');
    }
}
