<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenjadwalanEfektif extends Model
{
    protected $table = 'penjadwalan_efektif';

    protected $fillable = [
        'id_unit',
        'id_kelas',
        'nama',
        'kategori',
        'tanggal_mulai',
        'tanggal_selesai',
        'created_by',
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'id_unit', 'id');
    }

    public function unit()
    {
        return $this->belongsTo(Organization::class, 'created_by', 'id');
    }

    public function kategoriPenjadwalan()
    {
        return $this->belongsTo(PenjadwalanKategori::class, 'kategori', 'id');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id');
    }

    public function penjadwalanEfektifKelas()
    {
        return $this->hasMany(PenjadwalanEfektifKelas::class, 'id_penjadwalan_efektif', 'id');
    }
}
