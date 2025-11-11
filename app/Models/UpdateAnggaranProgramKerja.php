<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UpdateAnggaranProgramKerja extends Model
{
    protected $table = 'update_anggaran_program_kerja';

    protected $fillable = [
        'id_program_kerja',
        'id_item_anggaran',
        'keterangan',
        'q1_kuantitas',
        'satuan_kuantitas',
        'q2_frekuensi',
        'satuan_frekuensi',
        'q3_volume',
        'satuan_volume',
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
}
