<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use App\Traits\HasModelPermissions;

class BaseModel extends Model
{
    use HasModelPermissions;

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (!self::checkPermission('can_create', $model)) {
                abort(403, 'Unauthorized to create ' . class_basename($model));
            }
        });

        static::updating(function ($model) {
            if (!self::checkPermission('can_update', $model)) {
                abort(403, 'Unauthorized to update ' . class_basename($model));
            }
        });

        static::deleting(function ($model) {
            if (!self::checkPermission('can_delete', $model)) {
                abort(403, 'Unauthorized to delete ' . class_basename($model));
            }
        });
    }

    public static function checkPermission(string $action, Model $model): bool
    {
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        $permissionName = strtolower(class_basename($model));

        return $user->hasPermission($permissionName, $action);
    }

    protected function performDeleteOnModel()
    {
        if (!self::checkPermission('can_delete', $this)) {
            abort(403, 'Unauthorized to delete ' . class_basename($this));
        }

        parent::performDeleteOnModel();
    }

    protected function performUpdate($query)
    {
        if (!self::checkPermission('can_update', $this)) {
            abort(403, 'Unauthorized to update ' . class_basename($this));
        }

        parent::performUpdate($query);
    }

    protected function performInsert($query)
    {
        if (!self::checkPermission('can_create', $this)) {
            abort(403, 'Unauthorized to create ' . class_basename($this));
        }

        parent::performInsert($query);
    }
}
