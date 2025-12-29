<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Http\Request;

class RolePermissionController extends Controller
{
    public function edit(Role $role)
    {
        $permissions = Permission::all();

        // prepare convenient map: [ permission_id => ['can_create' => bool, ...] ]
        $rolePermissions = $role->permissions->mapWithKeys(function ($perm) {
            return [
                $perm->id => [
                    'can_create' => (bool) $perm->pivot->can_create,
                    'can_view' => (bool) $perm->pivot->can_view,
                    'can_update' => (bool) $perm->pivot->can_update,
                    'can_delete' => (bool) $perm->pivot->can_delete,
                ],
            ];
        })->toArray();

        return view('admin.settings.roles.permissions', compact('role', 'permissions', 'rolePermissions'));
    }

    public function update(Request $request, Role $role)
    {
        // $request->permissions expected: [ permission_id => ['can_create' => 'on', 'can_view' => 'on', ...], ... ]
        $syncData = [];

        foreach ($request->input('permissions', []) as $permissionId => $actions) {
            $syncData[$permissionId] = [
                'can_create' => isset($actions['can_create']),
                'can_view' => isset($actions['can_view']),
                'can_update' => isset($actions['can_update']),
                'can_delete' => isset($actions['can_delete']),
            ];
        }

        // sync with pivot data
        $role->permissions()->sync($syncData);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Permissions updated successfully!'
            ]);
        }

        return redirect()->route('admin.settings.roles.permissions', $role)->with('success', 'Permissions updated.');
    }
}
