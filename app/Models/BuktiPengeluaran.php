<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class BuktiPengeluaran extends Model
{
    protected $fillable = [
        'no_bukti',
        'tanggal',
        'keterangan',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function defisits()
    {
        return $this->hasMany(Defisit::class, 'id_bukti_pengeluaran');
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->no_bukti)) {
                $model->no_bukti = self::generateNoBukti($model);
            }
        });

        static::saving(function ($model) {
            if (empty($model->no_bukti)) {
                $model->no_bukti = self::generateNoBukti($model);
            }
        });
    }

    public static function generateNoBukti(BuktiPengeluaran $record)
    {
        $date = $record->tanggal ? Carbon::parse($record->tanggal) : now();
        $datePrefix = "BKK/" . $date->format('Ymd') . "/";

        $existing = self::where('no_bukti', 'like', $datePrefix . "%")
            ->pluck('no_bukti')
            ->map(function ($no) {
                $parts = explode('/', $no);
                return isset($parts[2]) && is_numeric($parts[2]) ? (int)$parts[2] : 0;
            });

        $nextNum = $existing->isNotEmpty() ? $existing->max() + 1 : 1;
        $seqNum = str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        return "{$datePrefix}{$seqNum}";
    }
}
