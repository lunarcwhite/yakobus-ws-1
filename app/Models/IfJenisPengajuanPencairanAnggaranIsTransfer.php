<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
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
        'invoice_pembayaran',
    ];

    protected function noRekening(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if ($value === null || $value === '') {
                    return $value;
                }
                $str = (string) $value;
                if (is_numeric($value) && stripos($str, 'e') !== false) {
                    return sprintf('%.0f', (float) $value);
                }
                return $str;
            },
            set: function ($value) {
                if ($value === null || $value === '') {
                    return $value;
                }
                $str = (string) $value;
                if (is_numeric($value) && stripos($str, 'e') !== false) {
                    return sprintf('%.0f', (float) $value);
                }
                return $str;
            }
        );
    }

    protected static function booted(): void
    {
        parent::booted();

        // Hapus file lama saat file diganti
        static::updating(function ($record) {
            if ($record->isDirty('invoice_pembayaran')) {

                $oldFile = $record->getOriginal('invoice_pembayaran');
                $newFile = $record->invoice_pembayaran;

                // Hapus hanya jika file lama ada
                // dan berbeda dengan file baru
                if (
                    $oldFile &&
                    $oldFile !== $newFile &&
                    Storage::disk('public')->exists($oldFile)
                ) {
                    Storage::disk('public')->delete($oldFile);
                }
            }
        });

        // Hapus file saat record dihapus
        static::deleted(function ($record) {
            if (
                $record->invoice_pembayaran &&
                Storage::disk('public')->exists($record->invoice_pembayaran)
            ) {
                Storage::disk('public')->delete($record->invoice_pembayaran);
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
