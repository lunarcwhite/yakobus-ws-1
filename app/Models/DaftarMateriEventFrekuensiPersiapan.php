<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class DaftarMateriEventFrekuensiPersiapan extends Model
{
    protected $table = 'daftar_materi_event_frekuensi_persiapans';

    protected $fillable = [
        'id_tgl_frekuensi',
        'id_original',
        'id_output_outcome',
        'materi',
        'deskripsi',
        'keterangan',
        'attachment'
    ];


    protected static function booted(): void
    {
        // 1. Hapus file lama jika user mengupload file baru (Edit/Replace)
        // atau jika user menghapus file dari form (menekan tanda X)
        static::updating(function ($record) {
            // Cek apakah kolom 'url_file' mengalami perubahan
            if ($record->isDirty('attachment')) {
                // Ambil nama file yang lama
                $oldFile = $record->getOriginal('attachment');

                // Jika file lama ada, hapus dari storage 'public'
                if ($oldFile && Storage::disk('public')->exists($oldFile)) {
                    Storage::disk('public')->delete($oldFile);
                }
            }
        });

        // 2. Hapus file jika baris data dihapus (Delete Record)
        static::deleted(function ($record) {
            // Jika ada file terlampir, hapus dari storage
            if ($record->url_file && Storage::disk('public')->exists($record->url_file)) {
                Storage::disk('public')->delete($record->url_file);
            }
        });
    }

    public function parent()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi', 'id');
    }

    public function original()
    {
        return $this->belongsTo(DaftarMateriEventFrekuensi::class, 'id_original', 'id');
    }

    public function outputOutcome()
    {
        return $this->belongsTo(OutputOutcome::class, 'id_output_outcome', 'id');
    }
}
