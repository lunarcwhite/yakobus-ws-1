<?php

namespace App\Services\ActivityLog;

use App\Services\ActivityLog\Transformers\BaseActivityTransformer;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

class ActivityLogEngine
{
    /**
     * Cache instantiated transformers.
     */
    protected static array $transformerInstances = [];

    /**
     * Log model activity using appropriate transformer.
     */
    public static function log(Model $model, string $event, array $oldAttributes = [], array $newAttributes = []): ?Activity
    {
        if (! config('activitylog.enabled', true)) {
            return null;
        }

        $transformer = static::resolveTransformer($model);

        return $transformer->transformAndLog($model, $event, $oldAttributes, $newAttributes);
    }

    /**
     * Resolve the transformer instance for a given model.
     */
    public static function resolveTransformer(Model $model): BaseActivityTransformer
    {
        $modelClass = get_class($model);
        $modelName = class_basename($modelClass);

        if (isset(static::$transformerInstances[$modelName])) {
            return static::$transformerInstances[$modelName];
        }

        $customTransformerClass = "App\\Services\\ActivityLog\\Transformers\\{$modelName}Transformer";

        if (class_exists($customTransformerClass)) {
            $instance = new $customTransformerClass();
        } else {
            $instance = new BaseActivityTransformer();
        }

        static::$transformerInstances[$modelName] = $instance;

        return $instance;
    }
}
