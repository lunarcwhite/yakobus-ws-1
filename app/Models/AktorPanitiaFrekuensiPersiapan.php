<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AktorPanitiaFrekuensiPersiapan extends Model
{
    protected $table = 'aktor_panitia_frekuensi_persiapans';

    protected $fillable = [
        'id_panitia_frekuensi_persiapan',
        'id_employee',
        'sumber',
        'kehadiran',
    ];

    protected $casts = [
        'kehadiran' => 'boolean',
    ];

    public function panitiaPersiapan()
    {
        return $this->belongsTo(PanitiaEventFrekuensiPersiapan::class, 'id_panitia_frekuensi_persiapan', 'id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }
}
