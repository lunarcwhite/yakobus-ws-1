<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OutputOutcome extends Model
{
    protected $table = 'output_outcome';

    protected $fillable = [
        'id_outcome',
        'output_outcome',
        'target',
        'keterangan',
    ];

    public function outcome()
    {
        return $this->belongsTo(Outcome::class, 'id_outcome');
    }
}
