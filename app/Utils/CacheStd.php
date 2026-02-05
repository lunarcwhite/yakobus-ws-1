<?php

namespace App\Utils;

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

        return Cache::remember($key, $ttl, $resolver);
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

        return Cache::get($key, $default);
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

        Cache::put($key, $value, $ttl);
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

        return Cache::forget($key);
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
}
