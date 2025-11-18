<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanHonor extends Model
{
    protected $table = 'pengajuan_honor';

    protected $fillable = [
        'id',
        'id_program_kerja',
        'id_employee',
        'bulan',
        'kegiatan',
        'tanggal_mulai_kegiatan',
        'tanggal_selesai_kegiatan',
        'jumlah_frekuensi',
        'id_satuan_frekuensi',
        'anggaran_per_kegiatan',
        'catatan',
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee');
    }

    public function satuanFrekuensi()
    {
        return $this->belongsTo(SatuanFrekuensi::class, 'id_satuan_frekuensi');
    }
}
