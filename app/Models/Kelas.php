<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    protected $fillable = [
        'nama_kelas',
        'jumlah_jp_per_minggu',
        'durasi_per_jp',
        'jam_mulai_sekolah',
        'jam_selesai_sekolah',
        'jam_efektif_mulai_pembelajaran',
        'jam_efektif_selesai_pembelajaran',
        'id_organization',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'id_organization', 'id');
    }

    public function jamIstirahat(): HasMany
    {
        return $this->hasMany(JamIstirahat::class, 'id_kelas', 'id');
    }

    public function penjadwalanEfektif(): HasMany
    {
        return $this->hasMany(PenjadwalanEfektif::class, 'id_kelas', 'id');
    }
}
