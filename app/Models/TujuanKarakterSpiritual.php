<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TujuanKarakterSpiritual extends Model
{
    protected $fillable = [
        'tujuan'
    ];

    public function karakterSpiritualEvent()
    {
        return $this->hasMany(KarakterSpiritualEvent::class, 'id_tujuan_karakter_spiritual', 'id');
    }
}
