<?php

namespace App\Utils\Cache;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

class CacheStd
{
    public const PREFIX = 'app';
    public const DEFAULT_TTL_MINUTES = 15; // karena kamu bilang sering dipakai

    /**
     * Buat key yang konsisten.
     * Contoh: CacheStd::key('program_kerja', 123, 'overlap_date')
     * => "app:program_kerja:123:overlap_date"
     */
    public static function key(string|int|null ...$parts): string
    {
        $clean = array_map(function ($p) {
            $p = is_null($p) ? 'null' : (string) $p;
            $p = trim($p);

            $p = Str::of($p)
                ->lower()
                ->replace(' ', '_')
                ->toString();

            // aman untuk key cache
            $p = preg_replace('/[^a-z0-9\-\_:\.]+/i', '_', $p);

            return $p;
        }, $parts);

        array_unshift($clean, static::PREFIX);

        return implode(':', $clean);
    }

    /**
     * Remember standar.
     * - Jika store support tags => pakai tags
     * - Jika tidak support tags (database/file) => tags diabaikan (tidak error)
     */
    public static function remember(
        string $key,
        Closure $resolver,
        ?int $ttlMinutes = null,
        ?array $tags = null
    ) {
        $ttlMinutes ??= static::DEFAULT_TTL_MINUTES;
        $ttl = now()->addMinutes($ttlMinutes);

        // Coba pakai tags kalau ada
        if (!empty($tags)) {
            try {
                return Cache::tags($tags)->remember($key, $ttl, $resolver);
            } catch (Throwable $e) {
                // store (database/file) tidak support tags -> fallback tanpa tags
            }
        }

        try {
            return Cache::remember($key, $ttl, $resolver);
        } catch (Throwable $e) {
            // Fallback jika cache driver error (misal file permission / Redis down)
            return $resolver();
        }
    }

    public static function get(string $key, $default = null, ?array $tags = null)
    {
        if (!empty($tags)) {
            try {
                return Cache::tags($tags)->get($key, $default);
            } catch (Throwable $e) {
                // fallback
            }
        }

        try {
            return Cache::get($key, $default);
        } catch (Throwable $e) {
            return $default;
        }
    }

    public static function put(string $key, $value, ?int $ttlMinutes = null, ?array $tags = null): void
    {
        $ttlMinutes ??= static::DEFAULT_TTL_MINUTES;
        $ttl = now()->addMinutes($ttlMinutes);

        if (!empty($tags)) {
            try {
                Cache::tags($tags)->put($key, $value, $ttl);
                return;
            } catch (Throwable $e) {
                // fallback
            }
        }

        try {
            Cache::put($key, $value, $ttl);
        } catch (Throwable $e) {
            // ignore error
        }
    }

    public static function forget(string $key, ?array $tags = null): bool
    {
        if (!empty($tags)) {
            try {
                return Cache::tags($tags)->forget($key);
            } catch (Throwable $e) {
                // fallback
            }
        }

        try {
            return Cache::forget($key);
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Helper pola umum: entity + id + field
     * CacheStd::rememberById('program_kerja', 123, 'overlap_date', fn()=>...)
     */
    public static function rememberById(
        string $entity,
        int|string $id,
        string $field,
        Closure $resolver,
        ?int $ttlMinutes = null
    ) {
        $key = static::key($entity, $id, $field);

        // tags opsional, aman walau store database (akan diabaikan)
        $tags = [$entity, "{$entity}:{$id}"];

        return static::remember($key, $resolver, $ttlMinutes, $tags);
    }

    public static function forgetById(string $entity, int|string $id, string $field): bool
    {
        $key = static::key($entity, $id, $field);
        $tags = [$entity, "{$entity}:{$id}"];

        return static::forget($key, $tags);
    }

    /**
     * Get or set the cache version for a specific organization or globally.
     */
    public static function getCacheVersion(?int $organizationId = null): string
    {
        $key = $organizationId ? "cache_version_org_{$organizationId}" : "cache_version_global";
        return (string) Cache::rememberForever($key, fn() => (string) Str::uuid());
    }

    /**
     * Increment the cache version for a specific organization or globally.
     */
    public static function incrementCacheVersion(?int $organizationId = null): void
    {
        $key = $organizationId ? "cache_version_org_{$organizationId}" : "cache_version_global";
        Cache::put($key, (string) Str::uuid());
    }

    public static function getActivitiesCacheVersion(): string
    {
        return (string) Cache::rememberForever('cache_version_activities', fn() => (string) Str::uuid());
    }

    public static function incrementActivitiesCacheVersion(): void
    {
        Cache::put('cache_version_activities', (string) Str::uuid());
    }

    public static function getProjectsCacheVersion(): string
    {
        return (string) Cache::rememberForever('cache_version_projects', fn() => (string) Str::uuid());
    }

    public static function incrementProjectsCacheVersion(): void
    {
        Cache::put('cache_version_projects', (string) Str::uuid());
    }

    public static function getKelasSchedulesCacheVersion(): string
    {
        return (string) Cache::rememberForever('cache_version_kelas_schedules', fn() => (string) Str::uuid());
    }

    public static function incrementKelasSchedulesCacheVersion(): void
    {
        Cache::put('cache_version_kelas_schedules', (string) Str::uuid());
    }

    public static function getPenjadwalanGlobalCacheVersion(): string
    {
        return (string) Cache::rememberForever('cache_version_penjadwalan_global', fn() => (string) Str::uuid());
    }

    public static function incrementPenjadwalanGlobalCacheVersion(): void
    {
        Cache::put('cache_version_penjadwalan_global', (string) Str::uuid());
    }

    public static function getEkskurRatesCacheVersion(): string
    {
        return (string) Cache::rememberForever('cache_version_ekskur_rates', fn() => (string) Str::uuid());
    }

    public static function incrementEkskurRatesCacheVersion(): void
    {
        Cache::put('cache_version_ekskur_rates', (string) Str::uuid());
    }

    public static function getTransportFeeCacheVersion(): string
    {
        return (string) Cache::rememberForever('cache_version_transport_fee', fn() => (string) Str::uuid());
    }

    public static function incrementTransportFeeCacheVersion(): void
    {
        Cache::put('cache_version_transport_fee', (string) Str::uuid());
    }

    public static function getEkskurHonorCacheVersion(): string
    {
        return (string) Cache::rememberForever('cache_version_ekskur_honor', fn() => (string) Str::uuid());
    }

    public static function incrementEkskurHonorCacheVersion(): void
    {
        Cache::put('cache_version_ekskur_honor', (string) Str::uuid());
    }

    public static function getBinaPrestasiAkademikHonorCacheVersion(): string
    {
        return (string) Cache::rememberForever('cache_version_bina_prestasi_akademik_honor', fn() => (string) Str::uuid());
    }

    public static function incrementBinaPrestasiAkademikHonorCacheVersion(): void
    {
        Cache::put('cache_version_bina_prestasi_akademik_honor', (string) Str::uuid());
    }

    public static function getBinaPrestasiAkademikRatesCacheVersion(): string
    {
        return (string) Cache::rememberForever('cache_version_bina_prestasi_akademik_rates', fn() => (string) Str::uuid());
    }

    public static function incrementBinaPrestasiAkademikRatesCacheVersion(): void
    {
        Cache::put('cache_version_bina_prestasi_akademik_rates', (string) Str::uuid());
    }

    public static function getBinaPrestasiNonAkademikHonorCacheVersion(): string
    {
        return (string) Cache::rememberForever('cache_version_bina_prestasi_non_akademik_honor', fn() => (string) Str::uuid());
    }

    public static function incrementBinaPrestasiNonAkademikHonorCacheVersion(): void
    {
        Cache::put('cache_version_bina_prestasi_non_akademik_honor', (string) Str::uuid());
    }

    public static function getBinaPrestasiNonAkademikRatesCacheVersion(): string
    {
        return (string) Cache::rememberForever('cache_version_bina_prestasi_non_akademik_rates', fn() => (string) Str::uuid());
    }

    public static function incrementBinaPrestasiNonAkademikRatesCacheVersion(): void
    {
        Cache::put('cache_version_bina_prestasi_non_akademik_rates', (string) Str::uuid());
    }

    public static function getPendalamanMateriHonorCacheVersion(): string
    {
        return (string) Cache::rememberForever('cache_version_pendalaman_materi_honor', fn() => (string) Str::uuid());
    }

    public static function incrementPendalamanMateriHonorCacheVersion(): void
    {
        Cache::put('cache_version_pendalaman_materi_honor', (string) Str::uuid());
    }

    public static function getPendalamanMateriRatesCacheVersion(): string
    {
        return (string) Cache::rememberForever('cache_version_pendalaman_materi_rates', fn() => (string) Str::uuid());
    }

    public static function incrementPendalamanMateriRatesCacheVersion(): void
    {
        Cache::put('cache_version_pendalaman_materi_rates', (string) Str::uuid());
    }

    public static function clearProgramKerjaCache(int $organizationId, ?int $tahun = null): void
    {
        // Increment the cache versions to instantly invalidate versioned caches
        static::incrementCacheVersion($organizationId);
        static::incrementCacheVersion(null);

        $years = array_unique(array_filter([
            $tahun,
            (int) now()->format('Y'),
            (int) now()->format('Y') - 1,
            (int) now()->format('Y') + 1,
        ]));

        // Clear Plafon Guard cache
        Cache::forget("plafon_guard_{$organizationId}_all_5");
        Cache::forget("plafon_guard_{$organizationId}_all_5.0");
        foreach ($years as $y) {
            Cache::forget("plafon_guard_{$organizationId}_{$y}_5");
            Cache::forget("plafon_guard_{$organizationId}_{$y}_5.0");
        }

        // Clear Org Issues cache
        Cache::forget("org_issues_{$organizationId}_all_4_6");
        foreach ($years as $y) {
            Cache::forget("org_issues_{$organizationId}_{$y}_4_6");
        }

        // Clear Grand Total Owner cache
        $filters1 = ['organization_id' => $organizationId];
        Cache::forget('grand_total_owner_' . md5(json_encode($filters1)));

        $filters2 = ['organization_id' => null];
        Cache::forget('grand_total_owner_' . md5(json_encode($filters2)));

        $canCalculateValues = [4, 6, 1, 3]; // StatusApproval::canCalculateAnggaran()
        $filters3 = [
            'organization_id' => $organizationId,
            'tahun' => null,
            'status_approval' => $canCalculateValues,
        ];
        Cache::forget('grand_total_owner_' . md5(json_encode($filters3)));

        foreach ($years as $y) {
            $filters3Y = [
                'organization_id' => $organizationId,
                'tahun' => $y,
                'status_approval' => $canCalculateValues,
            ];
            Cache::forget('grand_total_owner_' . md5(json_encode($filters3Y)));
        }
    }
}
