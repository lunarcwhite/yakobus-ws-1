<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AktivitasOrganisasi extends Model
{
    protected $table = 'aktivitas_organisasi';

    protected $fillable = [
        'id_aktivitas',
        'id_organization',
    ];

    public function aktivitas()
    {
        return $this->belongsTo(PenjadwalanAktivitas::class, 'id_aktivitas', 'id');
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'id_organization', 'id');
    }
}
