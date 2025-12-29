<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Store;
use Illuminate\Support\Facades\Cache;

class ApiKeyAuthentication
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get API credentials from headers
        $apiKey = $request->header('X-API-Key');
        $apiSecret = $request->header('X-API-Secret');

        // Check if credentials are provided
        if (!$apiKey || !$apiSecret) {
            return response()->json([
                'success' => false,
                'message' => 'API credentials are required. Please provide X-API-Key and X-API-Secret headers.',
                'error_code' => 'MISSING_CREDENTIALS'
            ], 401);
        }

        // Use cache to reduce database queries for frequently accessed stores
        $cacheKey = 'api_auth_' . md5($apiKey);

        $store = Cache::remember($cacheKey, 300, function () use ($apiKey) {
            return Store::where('api_key', $apiKey)
                ->where('api_active', true)
                ->first();
        });

        // Check if store exists and is active
        if (!$store) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid API key or API access is disabled.',
                'error_code' => 'INVALID_API_KEY'
            ], 401);
        }

        // Verify API secret
        if (!$store->verifyApiSecret($apiSecret)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid API secret.',
                'error_code' => 'INVALID_API_SECRET'
            ], 401);
        }

        // Update last used timestamp (async to avoid blocking request)
        dispatch(function () use ($store) {
            $store->updateLastUsed();
        })->afterResponse();

        // Attach store to request for use in controllers
        $request->merge(['authenticated_store' => $store]);
        $request->attributes->set('store', $store);

        return $next($request);
    }
}
