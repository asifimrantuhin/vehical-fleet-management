<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ActivityLogService
{
    public static function log(
        string $action,
        Model $model,
        ?Model $user = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $description = null
    ): ActivityLog {
        $request = request();

        return ActivityLog::create([
            'user_id' => $user ? $user->id : auth()->id(),
            'action' => $action,
            'model_type' => get_class($model),
            'model_id' => $model->id,
            'description' => $description ?? self::generateDescription($action, $model),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }

    public static function logCreate(Model $model, ?Model $user = null, ?string $description = null): ActivityLog
    {
        return self::log('created', $model, $user, null, $model->toArray(), $description);
    }

    public static function logUpdate(Model $model, array $oldValues, array $newValues, ?Model $user = null, ?string $description = null): ActivityLog
    {
        return self::log('updated', $model, $user, $oldValues, $newValues, $description);
    }

    public static function logDelete(Model $model, ?Model $user = null, ?string $description = null): ActivityLog
    {
        return self::log('deleted', $model, $user, $model->toArray(), null, $description);
    }

    public static function logView(Model $model, ?Model $user = null, ?string $description = null): ActivityLog
    {
        return self::log('viewed', $model, $user, null, null, $description);
    }

    protected static function generateDescription(string $action, Model $model): string
    {
        $modelName = class_basename($model);
        
        $descriptions = [
            'created' => "{$modelName} was created",
            'updated' => "{$modelName} was updated",
            'deleted' => "{$modelName} was deleted",
            'viewed' => "{$modelName} was viewed",
        ];

        return $descriptions[$action] ?? "Action {$action} performed on {$modelName}";
    }
}

