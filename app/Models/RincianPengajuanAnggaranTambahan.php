<?php

namespace App\Models;

use App\Models\Scopes\ActiveTahunPelajaranScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RincianPengajuanAnggaranTambahan extends Model
{
    protected $table = 'rincian_pengajuan_anggaran_tambahans';

    protected $fillable = [
        'id_pengajuan_anggaran_tambahan',
        'id_item_anggaran',
        'keterangan',
        'jumlah_pengajuan',
        'id_anggaran_program_kerja',
    ];

    protected $casts = [
        'jumlah_pengajuan' => 'decimal:5',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new ActiveTahunPelajaranScope('pengajuanAnggaranTambahan.tanggalPelaksanaanKegiatan.programKerja'));

        static::saved(function ($model) {
            $model->pengajuanAnggaranTambahan?->recalculateTotal();
        });

        static::deleted(function ($model) {
            $model->pengajuanAnggaranTambahan?->recalculateTotal();
        });
    }

    public function pengajuanAnggaranTambahan(): BelongsTo
    {
        return $this->belongsTo(PengajuanAnggaranTambahan::class, 'id_pengajuan_anggaran_tambahan');
    }

    public function itemAnggaran(): BelongsTo
    {
        return $this->belongsTo(ItemAnggaran::class, 'id_item_anggaran');
    }

    public function anggaranProgramKerja(): BelongsTo
    {
        return $this->belongsTo(AnggaranProgramKerja::class, 'id_anggaran_program_kerja');
    }
}
