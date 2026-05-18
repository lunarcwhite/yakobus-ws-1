<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RincianKebutuhanEventFrekuensiPersiapan extends Model
{
    protected $table = 'rincian_kebutuhan_event_frekuensi_persiapans';

    protected $fillable = [
        'id_kebutuhan_event_persiapan',
        'item_kebutuhan',
        'jumlah',
        'durasi',
        'status_kesiapan'
    ];

    public function kebutuhanEventPersiapan()
    {
        return $this->belongsTo(KebutuhanEventFrekuensiPersiapan::class, 'id_kebutuhan_event_persiapan', 'id');
    }
}
