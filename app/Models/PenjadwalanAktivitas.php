<?php

namespace App\Models;

use App\Enums\StatusFrekuensi;
use Illuminate\Database\Eloquent\Model;

class PenjadwalanAktivitas extends Model
{
    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope(customCallback: function ($builder, $currentId) {
            $builder->where(function ($query) use ($currentId) {
                $query->whereNull('pj_activities.id_program_kerja')
                      ->orWhereHas('programKerja', fn ($q) => $q->where('id_tahun_pelajaran', $currentId));
            });
        }));

        static::saved(fn () => \App\Utils\Cache\CacheStd::incrementActivitiesCacheVersion());
        static::deleted(fn () => \App\Utils\Cache\CacheStd::incrementActivitiesCacheVersion());
    }

    protected $table = 'pj_activities';

    protected $fillable = [
        'id_program_kerja',
        'nama',
        'kategori',
        'tanggal_mulai',
        'tanggal_selesai',
        'jam_mulai',
        'jam_selesai',
        'created_by',
        'id_tanggal_pelaksanaan_kegiatan',
        'frekuensi',
        'pelaksanaan_termasuk_hari_weekend',
        'is_active',
    ];

    protected $casts = [
        'frekuensi' => StatusFrekuensi::class,
    ];

    public function kategori()
    {
        return $this->belongsTo(PenjadwalanKategori::class, 'kategori', 'id');
    }

    public function unit()
    {
        return $this->belongsTo(Organization::class, 'created_by', 'id');
    }

    public function kategori_relation()
    {
        return $this->belongsTo(PenjadwalanKategori::class, 'kategori', 'id');
    }

    public function organisasi()
    {
        return $this->belongsToMany(Organization::class, 'aktivitas_organisasi', 'id_aktivitas', 'id_organization');
    }

    public function approvals()
    {
        return $this->hasMany(PenjadwalanAktivitasApproval::class, 'activity_id', 'id');
    }

    public function sasaranPesertaEvent()
    {
        return $this->hasMany(SasaranPesertaEvent::class, 'id_activities');
    }

    public function biWeeklyDatesEvent()
    {
        return $this->hasOne(BiWeeklyDatesEvent::class, 'id_tgl_penjadwalan');
    }

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function tanggalFrekuensi()
    {
        return $this->hasMany(TanggalFrekuensiPenjadwalanEvent::class, 'id_penjadwalan_aktivitas', 'id');
    }
}

// enum KategoriPenjadwalanAktivitas: string
// {
//     case PembelajaranEfektif = 'cat-1';
//     case Program = 'cat-2';
//     case Event = 'cat-3';
// }
