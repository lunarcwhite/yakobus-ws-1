<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TujuanEventFrekuensi extends Model
{
    protected $fillable = [
        'id_tgl_event_frekuensi',
        'target',
        'tujuan_event',
        'aktual',
        'attachment',
    ];

    protected static function booted(): void
    {
        static::updating(function ($record) {
            if ($record->isDirty('attachment')) {
                $oldFile = $record->getOriginal('attachment');
                if ($oldFile && \Illuminate\Support\Facades\Storage::disk('public')->exists($oldFile)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($oldFile);
                }
            }
        });

        static::deleted(function ($record) {
            if ($record->attachment && \Illuminate\Support\Facades\Storage::disk('public')->exists($record->attachment)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($record->attachment);
            }
        });
    }

    public function tanggalFrekuensiPelaksanaanProject()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_event_frekuensi');
    }
}
