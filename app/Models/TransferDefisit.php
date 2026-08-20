<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class TransferDefisit extends Model
{
    protected $fillable = [
        'id_defisit',
        'nama_bank',
        'atas_nama',
        'rekening_tujuan',
        'tanggal_transfer',
        'bukti_transfer',
    ];

    public function defisit()
    {
        return $this->belongsTo(Defisit::class, 'id_defisit');
    }

    protected static function booted(): void
    {
        parent::booted();

        static::updating(function ($record) {
            if ($record->isDirty('bukti_transfer')) {
                $oldFile = $record->getOriginal('bukti_transfer');
                $newFile = $record->bukti_transfer;
                if ($oldFile && $oldFile !== $newFile && Storage::disk('public')->exists($oldFile)) {
                    Storage::disk('public')->delete($oldFile);
                }
            }
        });

        static::deleted(function ($record) {
            if ($record->bukti_transfer && Storage::disk('public')->exists($record->bukti_transfer)) {
                Storage::disk('public')->delete($record->bukti_transfer);
            }
        });
    }
}
