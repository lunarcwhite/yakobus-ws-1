<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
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
        'harga_satuan',
        'jenis_pembayaran',
        'status_anggaran',
    ];

    public function getTotalAnggaranAttribute()
    {
        $q1 = $this->q1_kuantitas ?? 0;
        $q2 = $this->q2_frekuensi ?? 0;
        $q3 = $this->q3_volume ?? 0;
        $harga = $this->harga_satuan ?? 0;

        return $q1 * $q2 * $q3 * $harga;
    }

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
