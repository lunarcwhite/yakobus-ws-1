<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GroupCek extends Model
{
    protected $fillable = [
        'no_cek',
        'tanggal',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function pengajuanPencairanAnggarans()
    {
        return $this->hasMany(PengajuanPencairanAnggaran::class, 'id_group_cek');
    }
}
