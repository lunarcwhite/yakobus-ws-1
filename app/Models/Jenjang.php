<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Jenjang extends Model
{
    protected $table = 'jenjang';

    protected $fillable = [
        'jenjang',
    ];

    public function sasaranPesertaProgramKerja()
    {
        return $this->hasMany(SasaranPesertaProgramKerja::class, 'id_jenjang');
    }

    public function sasaranPesertaEvent()
    {
        return $this->hasMany(SasaranPesertaEvent::class, 'id_jenjang');
    }

    public function kelas()
    {
        return $this->hasOne(Kelas::class, 'id_jenjang');
    }

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsToMany(
            TanggalPelaksanaanKegiatan::class,
            'sasaran_peserta_program_kerja', // Nama tabel pivot/perantara
            'id_jenjang',
            'id_tgl_event'
        );
    }
}
