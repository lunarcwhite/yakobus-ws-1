<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PengajuanAnggaranTransfer extends Model
{
    protected $table = 'pengajuan_anggaran_transfer';

    protected $fillable = [
        'id_transfer_pencairan_anggaran',
        'tanggal_pembayaran',
        'bank_sumber',
        'bukti_transfer',
    ];

    protected static function booted(): void
    {
        // 1. Hapus file lama jika user mengupload file baru (Edit/Replace)
        // atau jika user menghapus file dari form (menekan tanda X)
        static::updating(function ($record) {
            // Cek apakah kolom 'bukti_transfer' mengalami perubahan
            if ($record->isDirty('bukti_transfer')) {
                // Ambil nama file yang lama
                $oldFile = $record->getOriginal('bukti_transfer');

                // Jika file lama ada, hapus dari storage 'public'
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

    public function transferPencairanAnggaran()
    {
        return $this->belongsTo(IfJenisPengajuanPencairanAnggaranIsTransfer::class, 'id_transfer_pencairan_anggaran');
    }
}
