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
            \App\Utils\Cache\CacheStd::clearProgramKerjaCache($model->id);
            \App\Utils\Cache\CacheStd::incrementPenjadwalanGlobalCacheVersion();
        });

        static::deleted(function ($model) {
            \App\Utils\Cache\CacheStd::clearProgramKerjaCache($model->id);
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

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['anggaran_awal', 'anggaran_organization', 'jumlah_siswa', 'anggaran_per_siswa', 'anggaran_event_peserta_didik'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->log_name = 'organization';

        $oldBudget = (float) $this->getOriginal('anggaran_organization');
        $newBudget = (float) $this->anggaran_organization;

        $oldBudgetAwal = (float) $this->getOriginal('anggaran_awal');
        $newBudgetAwal = (float) $this->anggaran_awal;

        $descriptionParts = [];
        if ($oldBudgetAwal !== $newBudgetAwal) {
            $descriptionParts[] = sprintf(
                'Budget Awal Unit dari Rp %s menjadi Rp %s',
                number_format($oldBudgetAwal, 0, ',', '.'),
                number_format($newBudgetAwal, 0, ',', '.')
            );
        }

        if ($oldBudget !== $newBudget) {
            $descriptionParts[] = sprintf(
                'Baseline Budget Unit dari Rp %s menjadi Rp %s',
                number_format($oldBudget, 0, ',', '.'),
                number_format($newBudget, 0, ',', '.')
            );
        }

        $oldSiswa = (int) $this->getOriginal('jumlah_siswa');
        $newSiswa = (int) $this->jumlah_siswa;
        if ($oldSiswa !== $newSiswa) {
            $descriptionParts[] = sprintf('Jumlah Siswa dari %d menjadi %d', $oldSiswa, $newSiswa);
        }

        $oldPerSiswa = (float) $this->getOriginal('anggaran_per_siswa');
        $newPerSiswa = (float) $this->anggaran_per_siswa;
        if (abs($oldPerSiswa - $newPerSiswa) > 0.01) {
            $descriptionParts[] = sprintf('Anggaran per Siswa dari Rp %s menjadi Rp %s', number_format($oldPerSiswa, 0, ',', '.'), number_format($newPerSiswa, 0, ',', '.'));
        }

        $oldEventBudget = (float) $this->getOriginal('anggaran_event_peserta_didik');
        $newEventBudget = (float) $this->anggaran_event_peserta_didik;
        if (abs($oldEventBudget - $newEventBudget) > 0.01) {
            $descriptionParts[] = sprintf('Anggaran Event Peserta Didik dari Rp %s menjadi Rp %s', number_format($oldEventBudget, 0, ',', '.'), number_format($newEventBudget, 0, ',', '.'));
        }

        if (empty($descriptionParts)) {
            $description = sprintf('Mengubah Unit "%s"', $this->nama_organization);
        } else {
            $description = sprintf('Mengubah Unit "%s": %s', $this->nama_organization, implode(', ', $descriptionParts));
        }

        if ($this->triggered_by_event) {
            $description .= sprintf(' (Disetujui melalui Event: "%s")', $this->triggered_by_event->nama_kegiatan);
        }

        $activity->description = $description;
    }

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
