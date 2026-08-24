<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class NotaRealisasiAnggaran extends Model
{
    protected $table = 'nota_realisasi_anggarans';

    protected $fillable = [
        'id_tanggal_frekuensi_pelaksanaan_project',
        'attachment',
        'nama_nota',
        'deskripsi',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja'));

        static::updating(function ($record) {
            if ($record->isDirty('attachment')) {
                $oldFile = $record->getOriginal('attachment');
                if ($oldFile && Storage::disk('public')->exists($oldFile)) {
                    Storage::disk('public')->delete($oldFile);
                }
            }
        });

        static::deleted(function ($record) {
            if ($record->attachment && Storage::disk('public')->exists($record->attachment)) {
                Storage::disk('public')->delete($record->attachment);
            }
        });
    }

    public function tanggalFrekuensiPelaksanaanProject()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tanggal_frekuensi_pelaksanaan_project');
    }

    public function kategoriItemAnggaran()
    {
        return $this->belongsToMany(
            KategoriItemAnggaran::class,
            'kategori_item_anggaran_nota_realisasi',
            'id_nota_realisasi_anggaran',
            'id_kategori_item_anggaran'
        );
    }

    public function realisasiAnggaran()
    {
        return $this->hasMany(RealisasiAnggaran::class, 'id_nota_realisasi_anggaran', 'id');
    }
}
