<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SasaranPesertaProgramKerja extends Model
{
    protected $table = 'sasaran_peserta_program_kerja';

    protected $fillable = ['id_program_kerja', 'jumlah_peserta', 'id_jenjang', 'id_satuan_peserta'];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function jenjang()
    {
        return $this->belongsTo(Jenjang::class, 'id_jenjang');
    }

    public function satuanPeserta()
    {
        return $this->belongsTo(SatuanPeserta::class, 'id_satuan_peserta');
    }
}
