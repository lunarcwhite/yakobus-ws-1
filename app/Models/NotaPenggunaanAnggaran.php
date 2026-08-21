<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class NotaPenggunaanAnggaran extends Model
{
    protected $table = 'nota_penggunaan_anggarans';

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
        return $this->belongsToMany(KategoriItemAnggaran::class, 'kategori_item_anggaran_nota', 'id_nota_penggunaan_anggaran', 'id_kategori_item_anggaran');
    }

    public function penggunaanAnggaran()
    {
        return $this->hasMany(PenggunaanAnggaran::class, 'id_nota_penggunaan_anggaran', 'id');
    }
}
