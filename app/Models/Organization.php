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
    ];

    protected $casts = [
        'kategori' => KategoriOrganization::class,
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
        return self::whereIn('nama_organization', ['TK', 'SD', 'SMP', 'SMA', 'LII', 'CCD', 'MMP', 'HR', 'GA1', 'GA2']);
    }

    public function scopeYangDitampilkan($query)
    {
        return $query->whereIn('nama_organization', ['TK', 'SD', 'SMP', 'SMA', 'LII', 'CCD', 'MMP', 'HR', 'GA1', 'GA2']);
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
