<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PengajuanAnggaranTambahanTransfer extends Model
{
    protected $table = 'pengajuan_anggaran_tambahan_transfers';

    protected $fillable = [
        'id_pengajuan_anggaran_tambahan',
        'nama_bank',
        'atas_nama',
        'no_rekening',
        'invoice_pembayaran',
    ];

    protected static function booted(): void
    {
        static::updating(function ($record) {
            if ($record->isDirty('invoice_pembayaran')) {
                $oldFile = $record->getOriginal('invoice_pembayaran');
                if ($oldFile && Storage::disk('public')->exists($oldFile)) {
                    Storage::disk('public')->delete($oldFile);
                }
            }
        });

        static::deleted(function ($record) {
            if ($record->invoice_pembayaran && Storage::disk('public')->exists($record->invoice_pembayaran)) {
                Storage::disk('public')->delete($record->invoice_pembayaran);
            }
        });
    }

    public function pengajuanAnggaranTambahan(): BelongsTo
    {
        return $this->belongsTo(PengajuanAnggaranTambahan::class, 'id_pengajuan_anggaran_tambahan');
    }
}
