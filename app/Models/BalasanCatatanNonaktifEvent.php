<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BalasanCatatanNonaktifEvent extends Model
{
    protected $table = 'balasan_catatan_nonaktif_events';

    protected $fillable = [
        'id_catatan_nonaktif_event',
        'catatan',
        'created_by'
    ];

    public function catatanNonaktifEvent()
    {
        return $this->belongsTo(CatatanNonaktifEvent::class, 'id_catatan_nonaktif_event');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
