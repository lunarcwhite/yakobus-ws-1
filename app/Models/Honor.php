<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Honor extends Model
{
    protected $table = 'honor';

    protected $fillable = [
        'bulan',
        'id_program_kerja',
        'id_employee',
        'ekstrakurikuler',
        'fee',
        'transport',
        'catatan',
    ];
}
