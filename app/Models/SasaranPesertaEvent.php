<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SasaranPesertaEvent extends Model
{
    protected $table = 'sasaran_peserta_events';

    protected $fillable = [
        'jumlah_peserta',
        'id_activities',
        'id_jenjang',
        'id_satuan_peserta',
    ];

    public function aktivitas()
    {
        return $this->belongsTo(PenjadwalanAktivitas::class, 'id_activities', 'id');
    }

    public function jenjang()
    {
        return $this->belongsTo(Jenjang::class, 'id_jenjang', 'id');
    }

    public function satuanPeserta()
    {
        return $this->belongsTo(SatuanPeserta::class, 'id_satuan_peserta', 'id');
    }
}
