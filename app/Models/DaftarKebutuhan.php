<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DaftarKebutuhan extends Model
{
    protected $fillable = [
        'id_program_kerja',
        'id_klasifikasi_kebutuhan',
        'id_penyedia_kebutuhan',
        'id_satuan_kuantitas',
        'kebutuhan',
        'jumlah',
        'tanggal_mulai_dibutuhkan',
        'tanggal_selesai_dibutuhkan',
        'keterangan',
        'kategori',
        'aktivitas',
        'kelompok',
        'id_item_anggaran',
        'id_anggaran_program_kerja',
        'id_tanggal_pelaksanaan_kegiatan'
    ];

    /**
     * Get the programKkerja that owns the DaftarKebutuhan
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function programKerja(): BelongsTo
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id');
    }

    /**
     * Get the klasifikasiKebutuhan that owns the DaftarKebutuhan
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function klasifikasiKebutuhan(): BelongsTo
    {
        return $this->belongsTo(KlasifikasiKebutuhan::class, 'id_klasifikasi_kebutuhan', 'id');
    }

    /**
     * Get the penyediaKebutuhan that owns the DaftarKebutuhan
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function penyediaKebutuhan(): BelongsTo
    {
        return $this->belongsTo(PenyediaKebutuhan::class, 'id_penyedia_kebutuhan', 'id');
    }

    /**
     * Get the satuanKuantitas that owns the DaftarKebutuhan
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function satuanKuantitas(): BelongsTo
    {
        return $this->belongsTo(SatuanKuantitas::class, 'id_satuan_kuantitas', 'id');
    }

    public function itemAnggaran(): BelongsTo
    {
        return $this->belongsTo(ItemAnggaran::class, 'id_item_anggaran', 'id');
    }

    /**
     * Get the anggaranProgramKerja that owns the DaftarKebutuhan
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function anggaranProgramKerja(): BelongsTo
    {
        return $this->belongsTo(AnggaranProgramKerja::class, 'id_anggaran_program_kerja', 'id');
    }

    public function tanggalPelaksanaanKegiatan(): BelongsTo
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }
}
