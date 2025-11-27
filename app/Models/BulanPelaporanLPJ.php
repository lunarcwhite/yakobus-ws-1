<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BulanPelaporanLPJ extends Model
{
    protected $table = 'bulan_pelaporan_lpj';

    protected $fillable = [
        'id_program_kerja',
        'bulan_pelaporan',
        'status_lpj',
    ];

    /**
     * Get the programKerja that owns the BulanPelaporanLPJ
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id');
    }

    /**
     * Get all of the comments for the BulanPelaporanLPJ
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function realisasiAnggaran()
    {
        return $this->hasMany(RealisasiAnggaran::class, 'id_bulan_pelaporan_lpj', 'id');
    }

    public function approvalLpj()
    {
        return $this->hasOne(ApprovalLpj::class, 'id_bulan_pelaporan_lpj');
    }
}
