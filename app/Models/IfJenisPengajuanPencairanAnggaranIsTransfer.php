<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class IfJenisPengajuanPencairanAnggaranIsTransfer extends Model
{
    protected $table = 'transfer_pencairan_anggaran';

    protected $fillable = [
        'id_pencairan_anggaran',
        'nama_bank',
        'atas_nama',
        'no_rekening',
        'bukti_transfer',
    ];

    protected static function booted(): void
    {
        // 1. Hapus file lama jika user mengupload file baru (Edit/Replace)
        // atau jika user menghapus file dari form (menekan tanda X)
        static::updating(function ($record) {
            // Cek apakah kolom 'url_file' mengalami perubahan
            if ($record->isDirty('bukti_transfer')) {
                // Ambil nama file yang lama
                $oldFile = $record->getOriginal('bukti_transfer');

                // Jika file lama ada, hapus dari storage 'private'
                if ($oldFile && Storage::disk('public')->exists($oldFile)) {
                    Storage::disk('public')->delete($oldFile);
                }
            }
        });

        // 2. Hapus file jika baris data dihapus (Delete Record)
        static::deleted(function ($record) {
            // Jika ada file terlampir, hapus dari storage
            if ($record->bukti_transfer && Storage::disk('public')->exists($record->bukti_transfer)) {
                Storage::disk('public')->delete($record->bukti_transfer);
            }
        });
    }

    public function pengajuanPencairanAnggaran()
    {
        return $this->belongsTo(PengajuanPencairanAnggaran::class, 'id_pencairan_anggaran', 'id');
    }

    public function pengajuanAnggaranTransfer()
    {
        return $this->hasOne(PengajuanAnggaranTransfer::class, 'id_transfer_pencairan_anggaran', 'id');
    }
}
