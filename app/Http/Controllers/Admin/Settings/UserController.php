<?php

// app/Http/Controllers/Admin/UserController.php (updated: added check for 'ajax' input in addition to expectsJson for JSON responses)

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasPermission('users', 'can_view')) {
                abort(403, 'Unauthorized action.');
            }
            return $next($request);
        })->except(['create', 'store', 'edit', 'update', 'destroy']);

        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasPermission('users', 'can_create')) {
                abort(403, 'Unauthorized action.');
            }
            return $next($request);
        })->only(['create', 'store']);

        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasPermission('users', 'can_update')) {
                abort(403, 'Unauthorized action.');
            }
            return $next($request);
        })->only(['edit', 'update']);

        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasPermission('users', 'can_delete')) {
                abort(403, 'Unauthorized action.');
            }
            return $next($request);
        })->only(['destroy']);
    }

    public function index()
    {
        $users = User::with('role')->paginate(15);
        $roles = Role::all();

        return view('admin.settings.users.index', compact('users', 'roles'));
    }

    public function create()
    {
        // Optional: For direct access, redirect to index (since modal handles creation)
        return redirect()->route('admin.users.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role_id' => 'required|exists:roles,id',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role_id' => $validated['role_id'],
        ]);

        $user->load('role');

        if ($request->expectsJson() || $request->has('ajax')) {
            return response()->json([
                'success' => true,
                'message' => 'User created successfully.', // or 'User updated successfully.'
                'user' => $user
            ], 200); // Explicitly set 200 status
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    public function show(User $user)
    {
        $user->load('role');

        return view('admin.settings.users.show', compact('user'));
    }

    public function edit(User $user)
    {
        // Optional: For direct access, redirect to index (since modal handles editing)
        return redirect()->route('admin.users.index');
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role_id' => 'required|exists:roles,id',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role_id' => $validated['role_id'],
        ];

        if (isset($validated['password']) && !empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);
        $user->load('role');

        if ($request->expectsJson() || $request->has('ajax')) {
            return response()->json([
                'success' => true,
                'message' => 'User created successfully.', // or 'User updated successfully.'
                'user' => $user
            ], 200); // Explicitly set 200 status
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        // Prevent self-deletion
        if ($user->id === auth()->id()) {
            $message = 'You cannot delete your own account.';
            if (request()->expectsJson() || request()->has('ajax')) {
                return response()->json([
                    'success' => false,
                    'message' => $message
                ], 422);
            }
            return redirect()->route('admin.users.index')
                ->with('error', $message);
        }

        // Prevent super admin deletion
        if ($user->role && strtolower($user->role->name) === 'super-admin') {
            $message = 'Super admin users cannot be deleted.';
            if (request()->expectsJson() || request()->has('ajax')) {
                return response()->json([
                    'success' => false,
                    'message' => $message
                ], 422);
            }
            return redirect()->route('admin.users.index')
                ->with('error', $message);
        }

        $user->delete();

        if (request()->expectsJson() || request()->has('ajax')) {
            return response()->json([
                'success' => true,
                'message' => 'User deleted successfully.'
            ]);
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'User deleted successfully.');
    }
}
