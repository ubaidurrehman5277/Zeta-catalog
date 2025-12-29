<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();

        // If not logged in
        if (!$user) {
            abort(403, 'Unauthorized');
        }

        // If user is not admin
        if (!$user->role || $user->role->name !== 'admin') {
            abort(403, 'Access denied.');
        }

        return $next($request);
    }
}
