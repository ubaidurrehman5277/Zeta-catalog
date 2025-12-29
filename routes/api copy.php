<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\ProductApiController;
use App\Http\Controllers\Api\V1\AuthController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // ============================================================
    // STORE API - API Key Based Authentication
    // ============================================================
    Route::prefix('store')->middleware(['api.key', 'throttle:60,1'])->group(function () {

        // Product APIs - No additional permission middleware needed
        // The store is automatically authenticated via API key
        Route::prefix('products')->group(function () {

            // 1. Get single product by SKU
            Route::post('/get-by-sku', [ProductApiController::class, 'getProductBySku'])
                ->name('api.store.products.by-sku');

            // 2. Full Sync - Get all products (date-wise)
            Route::post('/sync/full', [ProductApiController::class, 'fullSync'])
                ->name('api.store.products.full-sync');

            // 3. Full Sync with Filters - Advanced filtering
            Route::post('/sync/filtered', [ProductApiController::class, 'filteredSync'])
                ->name('api.store.products.filtered-sync');

            // Additional useful endpoints
            Route::post('/search', [ProductApiController::class, 'search'])
                ->name('api.store.products.search');

            Route::post('/stats', [ProductApiController::class, 'stats'])
                ->name('api.store.products.stats');
        });

        // Store info endpoint
        Route::get('/info', function (Illuminate\Http\Request $request) {
            $store = $request->attributes->get('store');
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $store->id,
                    'name' => $store->name,
                    'region' => $store->region?->name,
                    'api_active' => $store->api_active,
                    'api_key_last_used' => $store->api_key_last_used,
                ]
            ]);
        })->name('api.store.info');
    });

    // ============================================================
    // USER API - Token Based Authentication (for admin panel users)
    // ============================================================

    // Auth routes (no authentication required)
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);

    // Protected user routes (for admin panel)
    Route::middleware(['auth:sanctum'])->group(function () {

        // Auth management
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);

        // Product APIs with permission middleware (for admin users)
        Route::prefix('products')->middleware('permission:products')->group(function () {

            Route::post('/get-by-sku', [ProductApiController::class, 'getProductBySku'])
                ->name('api.products.by-sku');

            Route::post('/sync/full', [ProductApiController::class, 'fullSync'])
                ->name('api.products.full-sync');

            Route::post('/sync/filtered', [ProductApiController::class, 'filteredSync'])
                ->name('api.products.filtered-sync');

            Route::post('/search', [ProductApiController::class, 'search'])
                ->name('api.products.search');

            Route::post('/stats', [ProductApiController::class, 'stats'])
                ->name('api.products.stats');
        });

    });
});
