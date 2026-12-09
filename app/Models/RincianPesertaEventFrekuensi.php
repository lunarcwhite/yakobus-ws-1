<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RincianPesertaEventFrekuensi extends Model
{
    protected $fillable = [
        'id_kategori_aktor',
        'id_tgl_frekuensi',
        'jenjang',
        'nama_peserta',
        'unit',
        'kehadiran',
    ];

    protected $casts = [
        'kehadiran' => 'boolean',
    ];

    /**
     * Nama peserta yang sudah terdaftar pada event frekuensi, untuk cek duplikat.
     * Baris dengan nama_peserta null (kolom nullable) dilewati agar flip() tidak error.
     */
    public static function existingNames(int $idTglFrekuensi, ?int $idKategoriAktor = null): array
    {
        $query = static::where('id_tgl_frekuensi', $idTglFrekuensi);

        if ($idKategoriAktor !== null) {
            $query->where('id_kategori_aktor', $idKategoriAktor);
        }

        return $query->pluck('nama_peserta')->filter()->flip()->all();
    }

    public function kategoriAktor()
    {
        return $this->belongsTo(KategoriAktor::class, 'id_kategori_aktor');
    }

    public function tanggalFrekuensiPelaksanaanProject()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi');
    }
}
