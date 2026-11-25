<?php

namespace App\Observers;

use App\Models\ActivityLogSetting;
use App\Services\ActivityLog\ActivityLogEngine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Spatie\Activitylog\Models\Activity;

class GlobalActivityObserver
{
    /**
     * Internal blacklisted model classes that should NEVER be logged to prevent infinite loops and noise.
     */
    protected static array $blacklistedClasses = [
        Activity::class,
        ActivityLogSetting::class,
        \App\Models\Session::class,
        \App\Models\Export::class,
        \App\Models\SsoNotificationPush::class,
    ];

    /**
     * Register global wildcard Eloquent listeners.
     */
    public static function register(): void
    {
        $observer = new static();

        Event::listen('eloquent.created: *', function (string $event, array $data) use ($observer) {
            $model = $data[0] ?? null;
            if ($model instanceof Model) {
                $observer->created($model);
            }
        });

        Event::listen('eloquent.updated: *', function (string $event, array $data) use ($observer) {
            $model = $data[0] ?? null;
            if ($model instanceof Model) {
                $observer->updated($model);
            }
        });

        Event::listen('eloquent.deleted: *', function (string $event, array $data) use ($observer) {
            $model = $data[0] ?? null;
            if ($model instanceof Model) {
                $observer->deleted($model);
            }
        });

        Event::listen('eloquent.restored: *', function (string $event, array $data) use ($observer) {
            $model = $data[0] ?? null;
            if ($model instanceof Model) {
                $observer->restored($model);
            }
        });

        Event::listen('eloquent.forceDeleted: *', function (string $event, array $data) use ($observer) {
            $model = $data[0] ?? null;
            if ($model instanceof Model) {
                $observer->forceDeleted($model);
            }
        });
    }

    /**
     * Handle model created event.
     */
    public function created(Model $model): void
    {
        if ($this->shouldSkip($model, 'created')) {
            return;
        }

        $new = $this->cleanAttributes($model->getAttributes());
        if (empty($new)) {
            return;
        }

        try {
            ActivityLogEngine::log($model, 'created', [], $new);
        } catch (\Throwable $e) {
            // Silently suppress logging errors to protect main business transactions
        }
    }

    /**
     * Handle model updated event.
     */
    public function updated(Model $model): void
    {
        if ($this->shouldSkip($model, 'updated')) {
            return;
        }

        $dirty = $model->getDirty();
        unset($dirty['updated_at'], $dirty['remember_token']);

        if (empty($dirty)) {
            return;
        }

        $old = array_intersect_key($model->getOriginal(), $dirty);
        $new = $dirty;

        try {
            ActivityLogEngine::log($model, 'updated', $this->cleanAttributes($old), $this->cleanAttributes($new));
        } catch (\Throwable $e) {
            // Silently suppress logging errors
        }
    }

    /**
     * Handle model deleted event.
     */
    public function deleted(Model $model): void
    {
        if ($this->shouldSkip($model, 'deleted')) {
            return;
        }

        $old = $this->cleanAttributes($model->getOriginal());

        try {
            ActivityLogEngine::log($model, 'deleted', $old, []);
        } catch (\Throwable $e) {
            // Silently suppress logging errors
        }
    }

    /**
     * Handle model restored event.
     */
    public function restored(Model $model): void
    {
        if ($this->shouldSkip($model, 'restored')) {
            return;
        }

        try {
            ActivityLogEngine::log($model, 'restored', [], $this->cleanAttributes($model->getAttributes()));
        } catch (\Throwable $e) {
            // Silently suppress logging errors
        }
    }

    /**
     * Handle model forceDeleted event.
     */
    public function forceDeleted(Model $model): void
    {
        if ($this->shouldSkip($model, 'forceDeleted')) {
            return;
        }

        try {
            ActivityLogEngine::log($model, 'forceDeleted', $this->cleanAttributes($model->getOriginal()), []);
        } catch (\Throwable $e) {
            // Silently suppress logging errors
        }
    }

    /**
     * Determine whether logging should be skipped for this model and event.
     */
    protected function shouldSkip(Model $model, string $event): bool
    {
        if (! config('activitylog.enabled', true)) {
            return true;
        }

        $class = get_class($model);
        $basename = class_basename($class);

        // 1. Check hardcoded blacklist
        if (in_array($class, static::$blacklistedClasses, true)) {
            return true;
        }

        // 2. Check system names (Job, Session, Token, etc.)
        if (str_contains($basename, 'Session') ||
            str_contains($basename, 'Job') ||
            str_contains($basename, 'Token') ||
            str_contains($basename, 'Cache') ||
            str_contains($basename, 'Migration') ||
            str_contains($basename, 'Export') ||
            str_contains($basename, 'Activity') ||
            str_contains($basename, 'Pivot')) {
            return true;
        }

        // 3. In test/isolated environments where activity_log table hasn't been created
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('activity_log')) {
                return true;
            }
        } catch (\Throwable $e) {
            return true;
        }

        // 4. Check dynamic settings from database
        try {
            if (! ActivityLogSetting::isModelLoggingEnabled($class, $event)) {
                return true;
            }
        } catch (\Throwable $e) {
            // In case table does not exist or error during early migrations
        }

        return false;
    }

    /**
     * Clean sensitive or unwanted attributes before logging.
     */
    protected function cleanAttributes(array $attributes): array
    {
        unset(
            $attributes['password'],
            $attributes['remember_token'],
            $attributes['token'],
            $attributes['secret'],
            $attributes['payload']
        );

        return $attributes;
    }
}
