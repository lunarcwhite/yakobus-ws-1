<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class QuartalDate extends Model
{
    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope(column: 'id_tahun_pelajaran'));

        static::creating(function ($model) {
            if (empty($model->id_tahun_pelajaran) && \Illuminate\Support\Facades\Schema::hasColumn($model->getTable(), 'id_tahun_pelajaran')) {
                $model->id_tahun_pelajaran = TahunPelajaran::currentId();
            }
        });
    }

    protected $fillable = [
        'id_tahun_pelajaran',
        'nama_quartal',
        'tanggal_mulai',
        'tanggal_selesai',
        'status_active'
    ];

    public function tahunPelajaran()
    {
        return $this->belongsTo(TahunPelajaran::class, 'id_tahun_pelajaran');
    }

    /**
     * Dapatkan model QuartalDate yang aktif untuk auto-select filter.
     * Menggunakan aturan pergeseran H-1 bulan sebelum tanggal_mulai quartal (planning window).
     */
    public static function getAutoSelectQuartal(?CarbonInterface $date = null): ?self
    {
        $baseDate = $date ? $date->copy() : now();
        $targetDate = $baseDate->copy()->addMonthNoOverflow()->format('Y-m-d');

        $quartal = static::whereDate('tanggal_mulai', '<=', $targetDate)
            ->whereDate('tanggal_selesai', '>=', $targetDate)
            ->first();

        if ($quartal) {
            return $quartal;
        }

        // Fallback 1: Cocokkan tanggal saat ini tanpa pergeseran
        $currentDate = $baseDate->format('Y-m-d');
        $fallback = static::whereDate('tanggal_mulai', '<=', $currentDate)
            ->whereDate('tanggal_selesai', '>=', $currentDate)
            ->first();

        if ($fallback) {
            return $fallback;
        }

        // Fallback 2: Jika targetDate berada di masa depan melampaui quartal terakhir, ambil quartal terakhir
        $lastQuartal = static::orderBy('tanggal_selesai', 'desc')->first();
        if ($lastQuartal && $targetDate > $lastQuartal->tanggal_selesai) {
            return $lastQuartal;
        }

        // Fallback 3: Quartal pertama
        return static::orderBy('tanggal_mulai', 'asc')->first();
    }

    /**
     * Dapatkan ID QuartalDate yang aktif untuk auto-select filter.
     */
    public static function getAutoSelectId(?CarbonInterface $date = null): ?int
    {
        return static::getAutoSelectQuartal($date)?->id;
    }

    /**
     * Dapatkan daftar opsi quartal untuk dropdown filter Filament:
     * [id => 'Q1 (01 Jul 2026 - 30 Sep 2026)']
     */
    public static function getFilterOptions(): array
    {
        return static::all()->mapWithKeys(function ($q) {
            $start = \Illuminate\Support\Carbon::parse($q->tanggal_mulai)->format('d M Y');
            $end = \Illuminate\Support\Carbon::parse($q->tanggal_selesai)->format('d M Y');
            return [$q->id => "{$q->nama_quartal} ({$start} - {$end})"];
        })->toArray();
    }
}

