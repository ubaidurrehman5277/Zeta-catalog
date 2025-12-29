<?php

namespace App\Traits;

use Illuminate\Support\Facades\Auth;

trait HasModelPermissions
{
    public static function checkPermission(string $action, $model): bool
    {
        $user = Auth::user();

        if (!$user) return false;

        $permissionName = strtolower(class_basename($model));

        return $user->hasPermission($permissionName, $action);
    }
}
