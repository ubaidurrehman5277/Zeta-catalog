<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $roles = Role::withCount('permissions')->get();
        return view('admin.settings.roles.index', compact('roles'));
    }

    public function create()
    {
        return view('admin.settings.roles.create');
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255|unique:roles,name']);

        Role::create(['name' => $request->name]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Role created successfully!'
            ]);
        }

        return redirect()->route('admin.settings.roles.index')->with('success', 'Role created.');
    }

    public function edit(Role $role)
    {
        return view('admin.settings.roles.edit', compact('role'));
    }

    public function update(Request $request, Role $role)
    {
        $request->validate(['name' => 'required|string|max:255|unique:roles,name,' . $role->id]);
        $role->update(['name' => $request->name]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Role updated successfully!'
            ]);
        }

        return redirect()->route('admin.settings.roles.index')->with('success', 'Role updated.');
    }

    public function destroy(Request $request, Role $role)
    {
        if ($request->ajax() || $request->wantsJson()) {
            try {
                $role->delete();
                return response()->json([
                    'success' => true,
                    'message' => 'Role deleted successfully!'
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error deleting role: ' . $e->getMessage()
                ], 500);
            }
        }

        $role->delete();
        return redirect()->route('admin.settings.roles.index')->with('success', 'Role deleted.');
    }
}
