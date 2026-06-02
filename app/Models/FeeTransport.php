<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeTransport extends Model
{
    protected $table = 'fee_transports';

    protected $fillable = [
        'nama',
        'jumlah',
        'keterangan',
    ];

    protected $casts = [
        'jumlah' => 'float',
    ];
}
