<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenjadwalanAktivitasUnit extends Model
{
    protected $table = 'pj_activity_units';

    protected $fillable = [
        'activity_id',
        'unit_id',
    ];

    public function unit()
    {
        return $this->belongsTo(Organization::class, 'unit_id', 'id');
    }

    public function activity()
    {
        return $this->belongsTo(PenjadwalanAktivitas::class, 'activity_id', 'id');
    }
}
