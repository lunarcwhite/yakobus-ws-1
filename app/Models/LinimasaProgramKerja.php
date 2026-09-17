<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class LinimasaProgramKerja extends Model
{
    protected $fillable = [
        'id_aktivitas_kunci',
        'id_employee',
        'rencana_mulai',
        'rencana_selesai',
        'kegiatan',
        'output',
        'aktual_selesai',
        'url_file',
        'status',
        'id_tanggal_pelaksanaan_kegiatan',
        'input_phase',
        'slug'
    ];

    public ?int $_daysLeft = null;

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('tanggalPelaksanaanKegiatan.programKerja'));
        // 0. Auto-complete status dan aktual_selesai jika ada url_file terlampir
        static::saving(function ($record) {
            if (!empty($record->url_file)) {
                $record->status = 1;
                if (empty($record->aktual_selesai)) {
                    $record->aktual_selesai = now()->toDateString();
                }
            } elseif ($record->exists && empty($record->url_file) && !empty($record->getOriginal('url_file'))) {
                $record->status = 0;
                $record->aktual_selesai = null;
            }
        });

        // 1. Hapus file lama jika user mengupload file baru (Edit/Replace)
        // atau jika user menghapus file dari form (menekan tanda X)
        static::updating(function ($record) {
            // Cek apakah kolom 'url_file' mengalami perubahan
            if ($record->isDirty('url_file')) {
                // Ambil nama file yang lama
                $oldFile = $record->getOriginal('url_file');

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

    /**
     * Get the user that owns the LinimasaProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }

    /**
     * Get the aktivitasKunci that owns the LinimasaProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function aktivitasKunci(): BelongsTo
    {
        return $this->belongsTo(AktivitasKunci::class, 'id_aktivitas_kunci', 'id');
    }

    public function tanggalPelaksanaanKegiatan(): BelongsTo
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }
}
