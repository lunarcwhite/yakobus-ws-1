<?php

namespace App\Models;

use App\Enums\KategoriOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Activitylog\Models\Activity;

class Organization extends Model
{
    protected $table = 'organization';

    protected $fillable = [
        'nama_organization',
        'anggaran_awal',
        'anggaran_organization',
        'jumlah_siswa',
        'anggaran_per_siswa',
        'anggaran_event_peserta_didik',
        'nama_organization_full',
        'kategori',
        'is_active',
        'tanggal_kunci_design_phase',
    ];

    protected $casts = [
        'kategori' => KategoriOrganization::class,
        'is_active' => 'boolean',
    ];

    protected static function booted()
    {
        static::saving(function ($model) {
            if ($model->id) {
                $count = \App\Models\Siswa::where('id_organization', $model->id)->count();
                if ($count > 0) {
                    $model->jumlah_siswa = $count;
                }

                if ($model->jumlah_siswa > 0) {
                    $model->anggaran_per_siswa = $model->anggaran_organization / $model->jumlah_siswa;
                }

                // Recalculate budget used for events whose participants have Jenjang that has relation to Kelas
                $kelasJenjangIds = \App\Models\Kelas::whereNotNull('id_jenjang')->pluck('id_jenjang')->unique()->toArray();
                $events = \App\Models\TanggalPelaksanaanKegiatan::whereHas('programKerja', function ($query) use ($model) {
                    $query->where('id_organization', $model->id);
                })->get();

                $totalPesertaDidikBudget = 0;
                foreach ($events as $event) {
                    $sasaran = $event->sasaranPeserta;
                    $hasKelasRelation = $sasaran->contains(function ($s) use ($kelasJenjangIds) {
                        return in_array($s->id_jenjang, $kelasJenjangIds);
                    });

                    if ($hasKelasRelation) {
                        $totalPesertaDidikBudget += $event->anggaranProgramKerja()->sum('total_budget_line');
                    }
                }
                $model->anggaran_event_peserta_didik = $totalPesertaDidikBudget;
            }
        });

        static::saved(function ($model) {
            if ($model->id) {
                \App\Utils\Cache\CacheStd::clearProgramKerjaCache((int) $model->id);
            }
            \App\Utils\Cache\CacheStd::incrementPenjadwalanGlobalCacheVersion();
        });

        static::deleted(function ($model) {
            if ($model->id) {
                \App\Utils\Cache\CacheStd::clearProgramKerjaCache((int) $model->id);
            }
            \App\Utils\Cache\CacheStd::incrementPenjadwalanGlobalCacheVersion();
        });
    }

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

    /**
     * Mendapatkan daftar opsi unit/organisasi aktif untuk filter dropdown Filament.
     *
     * @return array<int, string>
     */
    public static function getFilterOptions(): array
    {
        return static::query()
            ->where('is_active', true)
            ->orderBy('nama_organization')
            ->pluck('nama_organization', 'id')
            ->toArray();
    }

    /**
     * Scope untuk filter/dropdown — menampilkan semua unit yang aktif.
     * Untuk SUPER_ADMIN/PLH/YAYASAN: semua unit aktif.
     * Untuk role lain: hanya unit tempat user memiliki event/program kerja.
     */
    public function scopeTampilDiFilter($query, ?int $idEmployee = null)
    {
        $query->where('is_active', true);

        if ($idEmployee !== null) {
            $query->whereHas('programKerja.tanggalPelaksanaanKegiatan', function ($q) use ($idEmployee) {
                $q->where('id_employee', $idEmployee);
            });
        }

        return $query->orderBy('nama_organization');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject');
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

    public function ekstrakurikuler(): HasMany
    {
        return $this->hasMany(Ekstrakurikuler::class, 'id_organization', 'id');
    }

    public function masterFeeBinaPrestasiAkademik(): HasMany
    {
        return $this->hasMany(MasterFeeBinaPrestasiAkademik::class, 'id_organization', 'id');
    }

    public function masterFeeBinaPrestasiNonAkademik(): HasMany
    {
        return $this->hasMany(MasterFeeBinaPrestasiNonAkademik::class, 'id_organization', 'id');
    }

    public function ekstrakurikulerWs4(): HasMany
    {
        return $this->hasMany(EkstrakurikulerWs4::class, 'id_organization');
    }

    public function kepalaUnit()
    {
        return $this->hasOne(KepalaUnit::class, 'id_organization');
    }

    public ?object $triggered_by_event = null;

    public static function recalculateAnggaranEventPesertaDidikFor(int $organizationId): void
    {
        $org = self::find($organizationId);
        if ($org) {
            $org->save();
        }
    }

    public function users(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_organization', 'id_organization', 'id_user')
            ->withTimestamps();
    }

    public function employees(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'employee_organization', 'id_organization', 'id_employee')
            ->withTimestamps();
    }
}
