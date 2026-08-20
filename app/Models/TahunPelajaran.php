<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TahunPelajaran extends Model
{
    protected $table = 'tahun_pelajaran';

    protected $fillable = [
        'tahun_pelajaran',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function bidang()
    {
        return $this->hasMany(Bidang::class, 'tahun_pelajaran_id', 'id');
    }

    /**
     * Mendapatkan tahun pelajaran yang sedang aktif (is_active = true atau record ID terbaru).
     */
    public static function getActive(): ?self
    {
        return static::where('is_active', true)->latest('id')->first()
            ?? static::latest('id')->first();
    }

    /**
     * Mendapatkan tahun kalender awal dari string tahun pelajaran (misal: "2026/2027" -> 2026).
     */
    public function getStartYear(): int
    {
        if (preg_match('/^(\d{4})[\/\-](\d{4})$/', trim((string) $this->tahun_pelajaran), $matches)) {
            return (int) $matches[1];
        }
        if (preg_match('/^\d{4}$/', trim((string) $this->tahun_pelajaran), $matches)) {
            return (int) $matches[0];
        }
        return now()->year;
    }

    /**
     * Mendapatkan tahun kalender akhir dari string tahun pelajaran (misal: "2026/2027" -> 2027).
     */
    public function getEndYear(): int
    {
        if (preg_match('/^(\d{4})[\/\-](\d{4})$/', trim((string) $this->tahun_pelajaran), $matches)) {
            return (int) $matches[2];
        }
        if (preg_match('/^\d{4}$/', trim((string) $this->tahun_pelajaran), $matches)) {
            return (int) $matches[0] + 1;
        }
        return now()->year + 1;
    }
}
