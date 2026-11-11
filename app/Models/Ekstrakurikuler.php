<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ekstrakurikuler extends Model
{
    protected $table = 'ekstrakurikulers';

    protected $fillable = [
        'id_program_kerja',
        'id_organization',
        'ekskur_api_id',
        'nama_ekskul',
        'kategori',
        'is_wajib',
        'is_pilihan_1',
        'is_pilihan_2',
        'tempat_pelaksanaan',
        'kuota',
        'minimal_kuota',
        'deskripsi',
        'is_active',
        'fee_pertemuan',
        'fee_alternate',
    ];

    protected $casts = [
        'is_wajib' => 'boolean',
        'is_pilihan_1' => 'boolean',
        'is_pilihan_2' => 'boolean',
        'is_active' => 'boolean',
        'fee_pertemuan' => 'float',
        'fee_alternate' => 'float',
    ];

    /**
     * Get the programKerja that owns the Ekstrakurikuler
     */
    public function programKerja(): BelongsTo
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id');
    }

    /**
     * Get the organization that owns the Ekstrakurikuler
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'id_organization', 'id');
    }

    /**
     * Resolusi ID Program Kerja dengan fallback ProkerIsEkskur
     */
    public function getResolvedProgramKerjaIdAttribute(): ?int
    {
        return \App\Utils\Budget\SisaBudgetHelper::resolveProkerIdForEkskur($this);
    }

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));

        static::saved(function ($model) {
            \App\Utils\Cache\CacheStd::incrementEkskurRatesCacheVersion();
        });

        static::deleted(function ($model) {
            \App\Utils\Cache\CacheStd::incrementEkskurRatesCacheVersion();
        });
    }
}
