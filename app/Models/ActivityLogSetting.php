<?php

namespace App\Models;

use App\Utils\Cache\CacheStd;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class ActivityLogSetting extends Model
{
    protected $table = 'activity_log_settings';

    protected $fillable = [
        'subject_type',
        'events',
        'enabled',
    ];

    protected $casts = [
        'events' => 'array',
        'enabled' => 'boolean',
    ];

    protected static function booted()
    {
        static::saved(function () {
            static::flushCache();
        });

        static::deleted(function () {
            static::flushCache();
        });
    }

    /**
     * Flush cache for activity log settings.
     */
    public static function flushCache(): void
    {
        CacheStd::forget(CacheStd::key('activity_log', 'settings'));
    }

    /**
     * Get all settings cached in memory / CacheStd.
     */
    public static function getAllSettingsCached(): Collection
    {
        try {
            return CacheStd::remember(
                CacheStd::key('activity_log', 'settings'),
                fn () => static::query()->get()->keyBy('subject_type'),
                60
            );
        } catch (\Throwable $e) {
            return static::query()->get()->keyBy('subject_type');
        }
    }

    /**
     * Check whether logging is enabled for a given subject type and event.
     */
    public static function isModelLoggingEnabled(string $subjectType, ?string $event = null): bool
    {
        $settings = static::getAllSettingsCached();
        $setting = $settings->get($subjectType);

        if (! $setting) {
            $basename = class_basename($subjectType);
            $setting = $settings->first(function ($s) use ($subjectType, $basename) {
                return $s->subject_type === $subjectType || class_basename($s->subject_type) === $basename;
            });
        }

        if ($setting) {
            if (! $setting->enabled) {
                return false;
            }

            if ($event && ! empty($setting->events) && is_array($setting->events)) {
                return in_array(strtolower($event), array_map('strtolower', $setting->events), true);
            }

            return true;
        }

        // Default: enabled if not explicitly configured/disabled
        return true;
    }
}
