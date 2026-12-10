<?php

namespace App\Utils\Cache;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class CacheStd
{
    public const PREFIX = 'app';
    public const DEFAULT_TTL_MINUTES = 15; // karena kamu bilang sering dipakai

    /**
     * Set of version keys that have been scheduled for update after the current active database transaction commits.
     * Prevents duplicate writes and lock contention on MySQL's cache table during bulk database operations.
     *
     * @var array<string, bool>
     */
    protected static array $deferredVersionKeys = [];

    /**
     * Track whether the rollback listener has been registered.
     */
    protected static bool $rollbackListenerRegistered = false;

    /**
     * Pastikan listener rollback terpasang agar jika DB transaction rollback,
     * deferred keys yang tertunda otomatis dibersihkan dan tidak memblokir update selanjutnya.
     */
    protected static function ensureRollbackListener(): void
    {
        if (!static::$rollbackListenerRegistered) {
            static::$rollbackListenerRegistered = true;
            try {
                Event::listen(\Illuminate\Database\Events\TransactionRolledBack::class, function () {
                    static::$deferredVersionKeys = [];
                });
            } catch (Throwable $e) {
                // Abaikan jika Event facade belum ready
            }
        }
    }

    /**
     * Reset daftar deferred version keys (berguna terutama untuk unit test isolation).
     */
    public static function resetDeferredVersionKeys(): void
    {
        static::$deferredVersionKeys = [];
    }

    /**
     * Dapatkan versi cache untuk suatu key tertentu secara aman tanpa lock database.
     * Menggunakan non-locking consistent read (Cache::get) terlebih dahulu.
     */
    public static function getVersionKey(string $key): string
    {
        try {
            $val = Cache::get($key);
            if ($val !== null && $val !== '') {
                return (string) $val;
            }
        } catch (Throwable $e) {
            // fallback jika koneksi database/cache driver sedang bermasalah
        }

        $uuid = (string) Str::uuid();
        static::updateVersionKey($key, $uuid);

        return $uuid;
    }

    /**
     * Perbarui versi cache dengan UUID baru (atau nilai tertentu).
     * Jika sedang berada di dalam DB transaction (DB::transactionLevel() > 0):
     * - Defer update ke DB::afterCommit()
     * - Melakukan deduplikasi sehingga ribuan pemanggilan dalam 1 transaksi hanya menghasilkan 1 kali write ke tabel cache.
     * - Mencegah lock contention & lock wait timeout (MySQL Error 1205) pada tabel cache.
     */
    public static function updateVersionKey(string $key, ?string $value = null): void
    {
        try {
            if (DB::transactionLevel() > 0) {
                static::ensureRollbackListener();

                if (isset(static::$deferredVersionKeys[$key])) {
                    return;
                }

                static::$deferredVersionKeys[$key] = true;

                DB::afterCommit(function () use ($key, $value) {
                    unset(static::$deferredVersionKeys[$key]);
                    static::safePutVersion($key, $value);
                });

                return;
            }
        } catch (Throwable $e) {
            // Fallback jika DB facade tidak dapat diakses
        }

        unset(static::$deferredVersionKeys[$key]);
        static::safePutVersion($key, $value);
    }

    /**
     * Tulis versi cache ke cache store dengan try-catch agar jika terjadi
     * kegagalan driver atau deadlock sementara tidak menggagalkan proses bisnis utama / background job.
     */
    public static function safePutVersion(string $key, ?string $value = null): void
    {
        $val = $value ?? (string) Str::uuid();

        try {
            Cache::forever($key, $val);
        } catch (Throwable $e) {
            Log::warning("CacheStd: gagal memperbarui version key [{$key}]: " . $e->getMessage());
        }
    }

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
        return static::getVersionKey($key);
    }

    /**
     * Increment the cache version for a specific organization or globally.
     */
    public static function incrementCacheVersion(?int $organizationId = null): void
    {
        $key = $organizationId ? "cache_version_org_{$organizationId}" : "cache_version_global";
        static::updateVersionKey($key);
    }

    public static function getActivitiesCacheVersion(): string
    {
        return static::getVersionKey('cache_version_activities');
    }

    public static function incrementActivitiesCacheVersion(): void
    {
        static::updateVersionKey('cache_version_activities');
    }

    public static function getProjectsCacheVersion(): string
    {
        return static::getVersionKey('cache_version_projects');
    }

    public static function incrementProjectsCacheVersion(): void
    {
        static::updateVersionKey('cache_version_projects');
    }

    public static function getKelasSchedulesCacheVersion(): string
    {
        return static::getVersionKey('cache_version_kelas_schedules');
    }

    public static function incrementKelasSchedulesCacheVersion(): void
    {
        static::updateVersionKey('cache_version_kelas_schedules');
    }

    public static function getPenjadwalanGlobalCacheVersion(): string
    {
        return static::getVersionKey('cache_version_penjadwalan_global');
    }

    public static function incrementPenjadwalanGlobalCacheVersion(): void
    {
        static::updateVersionKey('cache_version_penjadwalan_global');
    }

    public static function getEkskurRatesCacheVersion(): string
    {
        return static::getVersionKey('cache_version_ekskur_rates');
    }

    public static function incrementEkskurRatesCacheVersion(): void
    {
        static::updateVersionKey('cache_version_ekskur_rates');
    }

    public static function getTransportFeeCacheVersion(): string
    {
        return static::getVersionKey('cache_version_transport_fee');
    }

    public static function incrementTransportFeeCacheVersion(): void
    {
        static::updateVersionKey('cache_version_transport_fee');
    }

    public static function getEkskurHonorCacheVersion(): string
    {
        return static::getVersionKey('cache_version_ekskur_honor');
    }

    public static function incrementEkskurHonorCacheVersion(): void
    {
        static::updateVersionKey('cache_version_ekskur_honor');
    }

    public static function getBinaPrestasiAkademikHonorCacheVersion(): string
    {
        return static::getVersionKey('cache_version_bina_prestasi_akademik_honor');
    }

    public static function incrementBinaPrestasiAkademikHonorCacheVersion(): void
    {
        static::updateVersionKey('cache_version_bina_prestasi_akademik_honor');
    }

    public static function getBinaPrestasiAkademikRatesCacheVersion(): string
    {
        return static::getVersionKey('cache_version_bina_prestasi_akademik_rates');
    }

    public static function incrementBinaPrestasiAkademikRatesCacheVersion(): void
    {
        static::updateVersionKey('cache_version_bina_prestasi_akademik_rates');
    }

    public static function getBinaPrestasiNonAkademikHonorCacheVersion(): string
    {
        return static::getVersionKey('cache_version_bina_prestasi_non_akademik_honor');
    }

    public static function incrementBinaPrestasiNonAkademikHonorCacheVersion(): void
    {
        static::updateVersionKey('cache_version_bina_prestasi_non_akademik_honor');
    }

    public static function getBinaPrestasiNonAkademikRatesCacheVersion(): string
    {
        return static::getVersionKey('cache_version_bina_prestasi_non_akademik_rates');
    }

    public static function incrementBinaPrestasiNonAkademikRatesCacheVersion(): void
    {
        static::updateVersionKey('cache_version_bina_prestasi_non_akademik_rates');
    }

    public static function getPendalamanMateriHonorCacheVersion(): string
    {
        return static::getVersionKey('cache_version_pendalaman_materi_honor');
    }

    public static function incrementPendalamanMateriHonorCacheVersion(): void
    {
        static::updateVersionKey('cache_version_pendalaman_materi_honor');
    }

    public static function getBimbinganKhususHonorCacheVersion(): string
    {
        return static::getVersionKey('cache_version_bimbingan_khusus_honor');
    }

    public static function incrementBimbinganKhususHonorCacheVersion(): void
    {
        static::updateVersionKey('cache_version_bimbingan_khusus_honor');
    }

    public static function getPendalamanMateriRatesCacheVersion(): string
    {
        return static::getVersionKey('cache_version_pendalaman_materi_rates');
    }

    public static function incrementPendalamanMateriRatesCacheVersion(): void
    {
        static::updateVersionKey('cache_version_pendalaman_materi_rates');
    }

    public static function getBimbinganKhususRatesCacheVersion(): string
    {
        return static::getVersionKey('cache_version_bimbingan_khusus_rates');
    }

    public static function incrementBimbinganKhususRatesCacheVersion(): void
    {
        static::updateVersionKey('cache_version_bimbingan_khusus_rates');
    }

    public static function clearProgramKerjaCache(int $organizationId, ?int $tahun = null): void
    {
        try {
            if (DB::transactionLevel() > 0) {
                $dedupKey = "clear_progja_{$organizationId}_{$tahun}";
                if (isset(static::$deferredVersionKeys[$dedupKey])) {
                    return;
                }
                static::$deferredVersionKeys[$dedupKey] = true;

                DB::afterCommit(function () use ($organizationId, $tahun, $dedupKey) {
                    unset(static::$deferredVersionKeys[$dedupKey]);
                    static::doClearProgramKerjaCache($organizationId, $tahun);
                });
                return;
            }
        } catch (Throwable $e) {
            // fallback
        }

        static::doClearProgramKerjaCache($organizationId, $tahun);
    }

    protected static function doClearProgramKerjaCache(int $organizationId, ?int $tahun = null): void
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
        static::forget("plafon_guard_{$organizationId}_all_5");
        static::forget("plafon_guard_{$organizationId}_all_5.0");
        foreach ($years as $y) {
            static::forget("plafon_guard_{$organizationId}_{$y}_5");
            static::forget("plafon_guard_{$organizationId}_{$y}_5.0");
        }

        // Clear Org Issues cache
        static::forget("org_issues_{$organizationId}_all_4_6");
        foreach ($years as $y) {
            static::forget("org_issues_{$organizationId}_{$y}_4_6");
        }

        // Clear Grand Total Owner cache
        $filters1 = ['organization_id' => $organizationId];
        static::forget('grand_total_owner_' . md5(json_encode($filters1)));

        $filters2 = ['organization_id' => null];
        static::forget('grand_total_owner_' . md5(json_encode($filters2)));

        $canCalculateValues = [4, 6, 1, 3]; // StatusApproval::canCalculateAnggaran()
        $filters3 = [
            'organization_id' => $organizationId,
            'tahun' => null,
            'status_approval' => $canCalculateValues,
        ];
        static::forget('grand_total_owner_' . md5(json_encode($filters3)));

        foreach ($years as $y) {
            $filters3Y = [
                'organization_id' => $organizationId,
                'tahun' => $y,
                'status_approval' => $canCalculateValues,
            ];
            static::forget('grand_total_owner_' . md5(json_encode($filters3Y)));
        }
    }
}
