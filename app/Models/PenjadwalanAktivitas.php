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
        'id_tanggal_pelaksanaan_kegiatan',
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function kategori()
    {
        return $this->belongsTo(PenjadwalanKategori::class, 'kategori', 'id');
    }

    public function unit()
    {
        return $this->belongsTo(Organization::class, 'created_by', 'id');
    }

    public function kategori_relation()
    {
        return $this->belongsTo(PenjadwalanKategori::class, 'kategori', 'id');
    }

    public function organisasi()
    {
        return $this->belongsToMany(Organization::class, 'aktivitas_organisasi', 'id_aktivitas', 'id_organization');
    }

    public function approvals()
    {
        return $this->hasMany(PenjadwalanAktivitasApproval::class, 'activity_id', 'id');
    }

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }

    public function sasaranPesertaEvent()
    {
        return $this->hasMany(SasaranPesertaEvent::class, 'id_activities');
    }
}

// enum KategoriPenjadwalanAktivitas: string
// {
//     case PembelajaranEfektif = 'cat-1';
//     case Program = 'cat-2';
//     case Event = 'cat-3';
// }
