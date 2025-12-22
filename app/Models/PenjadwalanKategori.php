<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenjadwalanKategori extends Model
{
    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $table = 'pj_categories';

    protected $fillable = [
        'id',
        'name',
        'color',
        'priority',
    ];
}
