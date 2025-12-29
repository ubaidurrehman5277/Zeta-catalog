<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $permissions = Permission::latest()->paginate(10);
        return view('admin.settings.permissions.index', compact('permissions'));
    }

    public function create()
    {
        return view('admin.settings.permissions.create');
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255|unique:permissions,name']);
        $permission = Permission::create(['name' => $request->name]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Permission created.',
                'permission' => $permission // Return the created permission for dynamic append
            ]);
        }

        return redirect()->route('admin.settings.permissions.index')->with('success', 'Permission created.');
    }

    public function edit(Permission $permission)
    {
        return view('admin.settings.permissions.edit', compact('permission'));
    }

    public function update(Request $request, Permission $permission)
    {
        $request->validate(['name' => 'required|string|max:255|unique:permissions,name,' . $permission->id]);
        $permission->update(['name' => $request->name]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Permission updated.',
                'permission' => $permission // Return the updated permission for dynamic update
            ]);
        }

        return redirect()->route('admin.settings.permissions.index')->with('success', 'Permission updated.');
    }

    public function destroy(Permission $permission)
    {
        $permission->delete();

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Permission deleted.',
                // No need for permission data on delete
            ]);
        }

        return redirect()->route('admin.settings.permissions.index')->with('success', 'Permission deleted.');
    }
}
