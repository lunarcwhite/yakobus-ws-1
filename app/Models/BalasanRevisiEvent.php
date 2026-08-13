<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BalasanRevisiEvent extends Model
{
    protected $table = 'balasan_revisi_events';

    protected $fillable = [
        'id_revisi_event',
        'catatan',
        'created_by',
        'status'
    ];

    public function revisiEvent()
    {
        return $this->belongsTo(RevisiEvent::class, 'id_revisi_event', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
