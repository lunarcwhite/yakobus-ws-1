<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TanggalPelaksanaanKegiatan extends Model
{
    protected $table = 'tanggal_pelaksanaan_kegiatan';

    protected $casts = [
        'tanggal_mulai_kegiatan' => 'datetime',
        'tanggal_selesai_kegiatan' => 'datetime',
    ];

    protected $fillable = ['id_program_kerja', 'nama_kegiatan', 'tanggal_mulai_kegiatan', 'tanggal_selesai_kegiatan'];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }
}
