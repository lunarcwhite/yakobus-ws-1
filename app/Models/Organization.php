<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Organization extends Model
{
    protected $table = 'organization';

    protected $fillable = [
        'nama_organization',
    ];

    public function bidang()
    {
        return $this->hasMany(Bidang::class, 'id_unit', 'id');
    }
}
