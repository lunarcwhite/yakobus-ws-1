<?php

namespace App\Models;

use App\Enums\KategoriOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    protected $table = 'organization';

    protected $fillable = [
        'nama_organization',
        'anggaran_organization',
        'jumlah_siswa',
        'anggaran_per_siswa',
        'nama_organization_full',
        'kategori',
        'is_active',
    ];

    protected $casts = [
        'kategori' => KategoriOrganization::class,
        'is_active' => 'boolean',
    ];

    public function scopePendidikan($query)
    {
        return $query->where('kategori', KategoriOrganization::Pendidikan);
    }

    public function scopeNonPendidikan($query)
    {
        return $query->where('kategori', KategoriOrganization::NonPendidikan);
    }

    public static function yangPerluDitampilkan()
    {
        return self::where('is_active', true);
    }

    public function scopeYangDitampilkan($query)
    {
        return $query->where('is_active', true);
    }

    public function bidang()
    {
        return $this->hasMany(Bidang::class, 'id_unit', 'id');
    }

    public function programKerja(): HasMany
    {
        return $this->hasMany(ProgramKerja::class, 'id_organization', 'id');
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'id_kelas', 'id');
    }

    public function programOrganization()
    {
        return $this->hasMany(ProgramOrganization::class, 'id_organization');
    }
}
