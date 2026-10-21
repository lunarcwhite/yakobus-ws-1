<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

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

    protected static function booted()
    {
        static::saving(function ($model) {
            if ($model->is_active) {
                static::withoutGlobalScopes()
                    ->where('id', '!=', $model->id)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeLatestActive(Builder $query)
    {
        return $query->active()->latest('id');
    }

    /**
     * Id tahun pelajaran yang sedang dipakai.
     * Semua role (kecuali PIC/PIC_EVENT/PIC_LINIMASA) dapat meng-override
     * via session (global filter); selain itu = tahun aktif.
     */
    public static function currentId(): ?int
    {
        $context = app(\App\Utils\Database\ReadQueryContext::class);
        $connection = (new static)->getConnection();
        if (! $context->hasTable('tahun_pelajaran', $connection)) {
            return null;
        }

        $user = Auth::user();
        $canOverride = true;

        if ($user && method_exists($user, 'hasAnyRole') && $context->hasTable('roles', $connection)) {
            $managerialRoles = ['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN', 'KEPALA_UNIT', 'UNIT', 'MANAJEMEN', 'PURCHASING'];
            $restrictedRoles = ['PIC', 'PIC_EVENT', 'PIC_LINIMASA'];

            if ($user->hasAnyRole($managerialRoles)) {
                $activeRole = method_exists($user, 'currentActiveRole') ? $user->currentActiveRole() : session('active_role');
                $canOverride = ! ($activeRole && in_array($activeRole, $restrictedRoles, true));
            } else {
                $canOverride = false;
            }
        }

        if ($canOverride) {
            $override = session('tahun_pelajaran_aktif');
            if ($override) {
                return (int) $override;
            }
        }

        return $context->remember($connection, 'active_tahun_pelajaran',
            fn () => static::latestActive()?->value('id') ?? static::latest('id')?->value('id'));
    }

    public static function current(): ?self
    {
        $id = static::currentId();

        return $id ? static::withoutGlobalScopes()->find($id) : null;
    }

    public function bidang()
    {
        return $this->hasMany(Bidang::class, 'tahun_pelajaran_id', 'id');
    }

    public function quartalDates()
    {
        return $this->hasMany(QuartalDate::class, 'id_tahun_pelajaran');
    }

    /**
     * Mendapatkan tahun pelajaran yang sedang aktif (is_active = true atau record ID terbaru).
     */
    public static function getActive(): ?self
    {
        return static::latestActive()?->first()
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
