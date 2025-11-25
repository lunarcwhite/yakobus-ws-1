<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanPencairanAnggaran extends Model
{
    protected $table = 'pengajuan_pencairan_anggarans';

    protected $fillable = [
        'id_program_kerja',
        'keterangan_kebutuhan_anggaran',
        'jumlah_pengajuan_pencairan_anggaran',
        'tanggal_dibutuhkan',
        'jenis_pencairan_anggaran',
    ];

    /**
     * Get the programKerja that owns the PengajuanPencairanAnggaran
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id');
    }

    /**
     * Get all of the comments for the PengajuanPencairanAnggaran
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function kategoriItemAnggaranPengajuanPencairanAnggaran()
    {
        return $this->hasMany(KategoriItemAnggaranPengajuanPencairanAnggaran::class, 'id_pencairan_anggaran', 'id');
    }

    /**
     * Get the user associated with the PengajuanPencairanAnggaran
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function ifJenisPengajuanPencairanAnggaranIsTransfer()
    {
        return $this->hasOne(IfJenisPengajuanPencairanAnggaranIsTransfer::class, 'id_pencairan_anggaran', 'id');
    }

    public function pengajuanAnggaranDiterima()
    {
        return $this->hasOne(PengajuanAnggaranDiterima::class, 'id_pengajuan_pencairan_anggaran', 'id');
    }
}
