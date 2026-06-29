<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AktorPanitiaFrekuensi extends Model
{

    protected $fillable = [
        'id_employee',
        'id_panitia_frekuensi_event',
        'sumber',
        'kehadiran',
    ];

    protected $casts = [
        'kehadiran' => 'boolean',
    ];


    public function panitiaEvent()
    {
        return $this->belongsTo(PanitiaEventFrekuensi::class, 'id_panitia_frekuensi_event', 'id');
    }


    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }
}
