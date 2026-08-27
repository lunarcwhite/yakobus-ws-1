<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RekapHonorPerUnitSub extends Model
{
    protected $table = 'rekap_honor_sub';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $guarded = [];
}
