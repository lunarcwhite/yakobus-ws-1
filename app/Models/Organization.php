<?php

namespace App\Models;

use App\Enums\KategoriOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class Organization extends Model
{
    use LogsActivity;

    protected $table = 'organization';

    protected $fillable = [
        'nama_organization',
        'anggaran_organization',
        'jumlah_siswa',
        'anggaran_per_siswa',
        'nama_organization_full',
        'kategori',
        'is_active',
        'tanggal_kunci_design_phase',
    ];

    protected $casts = [
        'kategori' => KategoriOrganization::class,
        'is_active' => 'boolean',
        'tanggal_kunci_design_phase' => 'date',
    ];

    protected static function booted()
    {
        static::saved(function ($model) {
            \App\Utils\Cache\CacheStd::clearProgramKerjaCache($model->id);
        });

        static::deleted(function ($model) {
            \App\Utils\Cache\CacheStd::clearProgramKerjaCache($model->id);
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

    public function ekstrakurikulerWs4(): HasMany
    {
        return $this->hasMany(EkstrakurikulerWs4::class, 'id_organization');
    }

    public function kepalaUnit()
    {
        return $this->hasOne(KepalaUnit::class, 'id_organization');
    }

    public ?object $triggered_by_event = null;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['anggaran_organization'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->log_name = 'organization';

        $old = (float) $this->getOriginal('anggaran_organization');
        $new = (float) $this->anggaran_organization;

        $description = sprintf(
            'Mengubah Baseline Budget Unit "%s" dari Rp %s menjadi Rp %s',
            $this->nama_organization,
            number_format($old, 0, ',', '.'),
            number_format($new, 0, ',', '.')
        );

        if ($this->triggered_by_event) {
            $description .= sprintf(' (Disetujui melalui Event: "%s")', $this->triggered_by_event->nama_kegiatan);
        }

        $activity->description = $description;
    }
}
