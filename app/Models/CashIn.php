<?php

namespace App\Models;

use App\Enums\JenisPengembalian;
use Illuminate\Database\Eloquent\Model;

class CashIn extends Model
{
    protected $fillable = [
        'id_tanggal_frekuensi_pelaksanaan_project',
        'jumlah_yang_dikembalikan',
        'jenis_pengembalian',
    ];

    protected $casts = [
        'jenis_pengembalian' => JenisPengembalian::class,
    ];

    public function tanggalFrekuensiPelaksanaanProject()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tanggal_frekuensi_pelaksanaan_project');
    }
}
