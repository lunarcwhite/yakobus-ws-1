<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnggaranProgramKerja extends Model
{
    protected $table = 'anggaran_program_kerja';

    protected $fillable = [
        'id_program_kerja',
        'id_item_anggaran',
        'keterangan',
        'q1_kuantitas',
        'id_satuan_kuantitas',
        'q2_frekuensi',
        'id_satuan_frekuensi',
        'q3_volume',
        'id_satuan_volume',
        'jumlah_q1_q2_q3',
        'harga_satuan',
        'total',
        'jenis_pembayaran',
        'status_anggaran',
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function itemAnggaran()
    {
        return $this->belongsTo(ItemAnggaran::class, 'id_item_anggaran');
    }

    public function satuanKuantitas()
    {
        return $this->belongsTo(SatuanKuantitas::class, 'id_satuan_kuantitas');
    }

    public function satuanFrekuensi()
    {
        return $this->belongsTo(SatuanFrekuensi::class, 'id_satuan_frekuensi');
    }

    public function satuanVolume()
    {
        return $this->belongsTo(SatuanVolume::class, 'id_satuan_volume');
    }


    public function updateAnggaranProgramKerja()
    {
        return $this->hasOne(UpdateAnggaranProgramKerja::class, 'id_anggaran_program_kerja', 'id');
    }

    public function daftarKebutuhan()
    {
        return $this->hasMany(DaftarKebutuhan::class, 'id_anggaran_program_kerja', 'id');

    }
}
