<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenjadwalanKelas extends Model
{
    protected $table = 'penjadwalan_kelas';

    protected $fillable = [
        'id',
        'nama_hari',
        'id_kelas',
        'jam_mulai_sekolah',
        'jam_selesai_sekolah',
        'jam_efektif_mulai_pembelajaran',
        'jam_efektif_selesai_pembelajaran',
    ];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id');
    }

    public function jamIstirahat()
    {
        return $this->hasMany(JamIstirahat::class, 'id_penjadwalan_kelas', 'id');
    }

    public function jamPelajaran()
    {
        return $this->hasMany(JamPelajaran::class, 'id_penjadwalan_kelas', 'id');
    }

    public function penjadwalanEfektifKelas()
    {
        return $this->hasMany(PenjadwalanEfektifKelas::class, 'id_penjadwalan_kelas', 'id');
    }
}
