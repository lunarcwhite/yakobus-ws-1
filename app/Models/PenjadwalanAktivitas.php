<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenjadwalanAktivitas extends Model
{
    protected $table = 'pj_activities';

    protected $fillable = [
        'id_program_kerja',
        'nama',
        'kategori',
        'tanggal_mulai',
        'tanggal_selesai',
        'jam_mulai',
        'jam_selesai',
        'created_by',
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function unit()
    {
        return $this->belongsTo(Organization::class, 'created_by', 'id');
    }
}

enum KategoriPenjadwalanAktivitas: string
{
    case PembelajaranEfektif = 'cat-1';
    case Program = 'cat-2';
    case Kegiatan = 'cat-3';
}
