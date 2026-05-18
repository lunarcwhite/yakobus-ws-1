<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RincianKebutuhanEventFrekuensi extends Model
{
    protected $fillable = [
        'item_kebutuhan',
        'jumlah',
        'id_kebutuhan_event',
        'durasi'
    ];

    public function kebutuhanEvent()
    {
        return $this->belongsTo(KebutuhanEventFrekuensi::class, 'id_kebutuhan_event');
    }
}
