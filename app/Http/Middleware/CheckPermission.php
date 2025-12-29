<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckPermission
{
    /**
     * Handle an incoming request for API routes with permission checking.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $permission
     * @return mixed
     */
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = $request->user();

        // Check if user is authenticated
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        // Check if user has permission to view (minimum requirement for API access)
        if (!$user->canView($permission)) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied. You do not have permission to access this resource.',
                'required_permission' => $permission,
            ], 403);
        }

        return $next($request);
    }
}
