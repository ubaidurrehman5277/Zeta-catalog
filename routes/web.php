<?php

use App\Http\Controllers\Admin\PriceStockController;
use App\Http\Controllers\Admin\Settings\ConditionController;
use App\Http\Controllers\Admin\Settings\FtpSourceController;
use App\Http\Controllers\Admin\Settings\ManufacturerController;
use App\Http\Controllers\Admin\Settings\PriceStockRegionController;
use App\Http\Controllers\Admin\Settings\UserController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\ProductsAndStock\ProductController;
use App\Http\Controllers\Admin\Settings\VendorController;
use App\Http\Controllers\Admin\UnifiedFtpImportController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\Settings\LanguageController;
use App\Http\Controllers\Admin\Settings\RegionController;
use App\Http\Controllers\Admin\Settings\AttributeController;
use App\Http\Controllers\Admin\Settings\RoleController;
use App\Http\Controllers\Admin\Settings\PermissionController;
use App\Http\Controllers\Admin\Settings\RolePermissionController;
use App\Http\Controllers\Admin\ProductImages\ProductImageController;
use App\Http\Controllers\Admin\ProductImages\ImageBulkImportController;
use App\Http\Controllers\Admin\ProductsAndStock\BrowserProductImportController;
use App\Http\Controllers\Admin\ProductsAndStock\ImportExportController;
use App\Http\Controllers\Admin\LockingProducts\ProductLockController;
use App\Http\Controllers\Admin\LockingProducts\FieldLockController;
use App\Http\Controllers\Admin\ImportExportLocking\ImportExportLockController;
use App\Http\Controllers\Admin\Settings\StoreController;
use App\Http\Controllers\Admin\CsvConverter\CsvConverterController;
use App\Http\Controllers\Admin\DashboardController;

// Redirect root → login
Route::get('/', fn() => redirect()->route('login'));

// Public product page
Route::get('/products/{sku}/{regionId}', [ProductController::class, 'publicShow'])
    ->name('public.products.show');

// Authenticated user routes
Route::middleware(['auth'])->group(function () {

    // User profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Normal User Dashboard
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard')->middleware('permission:dashboard');

    /*
    |--------------------------------------------------------------------------
    | ADMIN PANEL (Protected by Spatie Permissions — Not "admin" middleware)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')->name('admin.')->group(function () {

        // Admin dashboard (Permission Controlled)
        Route::get('/dashboard', fn() => view('admin.dashboard'))
            ->name('dashboard')
            ->middleware('permission:dashboard');

        Route::get('/dashboard/data', [DashboardController::class, 'getDashboardData'])
            ->name('dashboard.data')
            ->middleware('permission:dashboard');

        Route::post('/dashboard/clear-cache', [DashboardController::class, 'clearCache'])
            ->name('dashboard.clear-cache')
            ->middleware('permission:dashboard');

        /*
        |--------------------------------------------------------------------------
        | Notifications
        |--------------------------------------------------------------------------
        */
        Route::prefix('notifications')->name('notifications.')->middleware('permission:notifications')->group(function () {

            Route::get('/fetch', [NotificationController::class, 'fetch'])->name('fetch');
            Route::post('/{id}/mark-read', [NotificationController::class, 'markAsRead'])->name('mark-read');
            Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::delete('/{id}', [NotificationController::class, 'destroy'])->name('destroy');
            Route::post('/clear-read', [NotificationController::class, 'clearRead'])->name('clear-read');
            Route::get('/stats', [NotificationController::class, 'stats'])->name('stats');

        });

        /*
        |--------------------------------------------------------------------------
        | Products
        |--------------------------------------------------------------------------
        */
        Route::middleware('permission:products')->group(function () {

            Route::get('/products/datatable', [ProductController::class, 'dataTable'])
                ->name('products.datatable');

            Route::get('/products/export/excel', [ProductController::class, 'exportExcel'])
                ->name('products.export.excel');

            Route::resource('products', ProductController::class);

            Route::get('products/{productId}/view/{regionId}', [ProductController::class, 'viewData'])
                ->name('products.view');

        });

        // Price & Stock Management
        Route::get('/price-stock', [PriceStockController::class, 'index'])->name('price-stock.index');
        Route::get('/price-stock/datatable', [PriceStockController::class, 'datatable'])->name('price-stock.datatable');
        Route::get('/price-stock/export-excel', [PriceStockController::class, 'exportExcel'])->name('price-stock.export-excel');
        Route::get('/price-stock/stale', [PriceStockController::class, 'staleProducts'])->name('price-stock.stale');
        Route::get('/price-stock/{product}', [PriceStockController::class, 'show'])->name('price-stock.show');

        /*
        |--------------------------------------------------------------------------
        | Import / Export
        |--------------------------------------------------------------------------
        */
        Route::prefix('import-export')->name('import-export.')->middleware('permission:import-export')->group(function () {

            Route::get('index', [BrowserProductImportController::class, 'index'])->name('index');
            Route::get('export-template', [ImportExportController::class, 'exportTemplate'])->name('export-template');
            Route::get('export-products', [ImportExportController::class, 'exportProducts'])->name('export-products');
            Route::post('import', [BrowserProductImportController::class, 'import'])->name('import');

            // FTP Import
            Route::get('ftp-import', [BrowserProductImportController::class, 'ftpImportIndex'])->name('ftp-import.index');
            Route::post('ftp-import', [BrowserProductImportController::class, 'importFromFtp'])->name('ftp-import');

            // Inside admin/import-export group (around line 86 in your routes file)
            Route::post('ftp-price-stock-import', [BrowserProductImportController::class, 'importPriceStockFromFtp'])
                ->name('ftp-price-stock-import');

            Route::get('stores/{regionId}', [BrowserProductImportController::class, 'getStores'])->name('stores');

            // History
            Route::get('history', [BrowserProductImportController::class, 'history'])->name('history');
            Route::get('history/{id}', [BrowserProductImportController::class, 'showHistory'])->name('history.show');
            Route::get('history/{history}/download', [BrowserProductImportController::class, 'downloadFile'])->name('history.download');
        });

        Route::prefix('unified-ftp-import')->name('unified-ftp-import.')->group(function () {
            Route::get('/', [UnifiedFtpImportController::class, 'index'])->name('index');
            Route::post('/', [UnifiedFtpImportController::class, 'store'])->name('store');
            Route::get('/history', [UnifiedFtpImportController::class, 'history'])->name('history');
            Route::get('/datatable', [UnifiedFtpImportController::class, 'datatable'])->name('datatable');
            Route::get('/{import}', [UnifiedFtpImportController::class, 'show'])->name('show');
            Route::get('/{import}/status', [UnifiedFtpImportController::class, 'status'])->name('status');
        });

        /*
        |--------------------------------------------------------------------------
        | Product Locks
        |--------------------------------------------------------------------------
        */
        // Route::prefix('product-locks')->name('product-locks.')->middleware('permission:product-locks')->group(function () {

        //     Route::get('full', [ProductLockController::class, 'fullIndex'])->name('full');
        //     Route::post('full-lock', [ProductLockController::class, 'fullLock'])->name('full-lock');

        //     Route::get('regionwise', [ProductLockController::class, 'regionwiseIndex'])->name('regionwise');
        //     Route::post('regionwise-products', [ProductLockController::class, 'regionwiseProducts'])->name('regionwise-products');
        //     Route::post('regionwise-lock', [ProductLockController::class, 'regionwiseLock'])->name('regionwise-lock');

        //     Route::get('products/{regionId}/{action}', [ProductLockController::class, 'getProducts'])->name('products');

        //     Route::get('history', [ProductLockController::class, 'historyIndex'])->name('history');
        //     Route::get('history/{id}', [ProductLockController::class, 'showHistory'])->name('history.show');
        //     Route::get('unlock-history', [ProductLockController::class, 'unlockHistoryIndex'])->name('unlock-history');
        // });

        Route::prefix('product-locks')->name('product-locks.')->middleware('permission:product-locks')->group(function () {
            Route::get('full', [ProductLockController::class, 'fullIndex'])->name('full');

            // ✅ NEW: DataTable endpoint instead of old products route
            Route::get('products-datatable', [ProductLockController::class, 'getProductsDataTable'])->name('products-datatable');
            Route::get('lock-stats/{regionId}', [ProductLockController::class, 'getLockStats'])->name('lock-stats');

            Route::post('full-lock', [ProductLockController::class, 'fullLock'])->name('full-lock');
            Route::get('regionwise', [ProductLockController::class, 'regionwiseIndex'])->name('regionwise');
            Route::post('regionwise-products', [ProductLockController::class, 'regionwiseProducts'])->name('regionwise-products');
            Route::post('regionwise-lock', [ProductLockController::class, 'regionwiseLock'])->name('regionwise-lock');
            Route::get('history', [ProductLockController::class, 'historyIndex'])->name('history');
            Route::get('history/{id}', [ProductLockController::class, 'showHistory'])->name('history.show');
            Route::get('unlock-history', [ProductLockController::class, 'unlockHistoryIndex'])->name('unlock-history');
        });

        /*
        |--------------------------------------------------------------------------
        | Field Locks
        |--------------------------------------------------------------------------
        */
        // Route::prefix('field-locks')->name('field-locks.')->middleware('permission:field-locks')->group(function () {

        //     Route::get('/', [FieldLockController::class, 'index'])->name('index');
        //     Route::get('attributes/{productId}/{regionId}/{action}', [FieldLockController::class, 'getProductAttributes'])->name('attributes');
        //     Route::get('products/{regionId}/{action}', [FieldLockController::class, 'getProducts'])->name('products');
        //     Route::post('lock', [FieldLockController::class, 'fieldLock'])->name('lock');

        // });

        Route::prefix('field-locks')->name('field-locks.')->middleware('permission:field-locks')->group(function () {
            Route::get('/', [FieldLockController::class, 'index'])->name('index');

            // ✅ NEW: DataTable endpoint for fast product loading
            Route::get('products-datatable', [FieldLockController::class, 'getProductsDataTable'])->name('products-datatable');

            // ✅ NEW: Get attributes for selected product
            Route::get('product-attributes/{productId}/{regionId}/{action}', [FieldLockController::class, 'getProductAttributesOptimized'])->name('product-attributes');

            Route::post('lock', [FieldLockController::class, 'fieldLock'])->name('lock');
        });

        /*
        |--------------------------------------------------------------------------
        | Import/Export Lock
        |--------------------------------------------------------------------------
        */
        Route::prefix('import-export-lock')->name('import-export-lock.')->middleware('permission:import-export-lock')->group(function () {

            // Full Lock
            Route::get('full', [ImportExportLockController::class, 'fullIndex'])->name('full');
            Route::post('full/import', [ImportExportLockController::class, 'fullImport'])->name('full.import');
            Route::get('full/sample', [ImportExportLockController::class, 'downloadSampleFull'])->name('full.sample');

            // Field Lock
            Route::get('field', [ImportExportLockController::class, 'fieldIndex'])->name('field');
            Route::post('field/import', [ImportExportLockController::class, 'fieldImport'])->name('field.import');
            Route::get('field/sample', [ImportExportLockController::class, 'downloadSampleField'])->name('field.sample');

        });

        /*
        |--------------------------------------------------------------------------
        | Product Images
        |--------------------------------------------------------------------------
        */
        Route::prefix('product-images')->name('product-images.')->middleware('permission:product-images')->group(function () {

            Route::get('manage', [ProductImageController::class, 'manageIndex'])->name('manage');
            Route::post('manage', [ProductImageController::class, 'storeFromSku'])->name('store-from-sku');
            Route::get('skus/{regionId}', [ProductImageController::class, 'getSkusByRegion'])->name('skus.by-region');
            Route::get('existing/{sku}/{regionId}', [ProductImageController::class, 'getExistingImages'])->name('existing');

        });

        /*
        |--------------------------------------------------------------------------
        | Image Import / Export
        |--------------------------------------------------------------------------
        */
        Route::prefix('import-export')->name('import-export.')->middleware('permission:import-export')->group(function () {

            Route::get('images/sample', [ImageBulkImportController::class, 'downloadSample'])->name('images.sample');
            Route::get('images', [ImageBulkImportController::class, 'index'])->name('images.index');
            Route::post('images/csv-import', [ImageBulkImportController::class, 'csvImport'])->name('images.csv-import');

            Route::get('ftp-image-import', [ImageBulkImportController::class, 'ftpImportIndex'])->name('ftp-image-import.index');
            Route::post('ftp-image-import', [ImageBulkImportController::class, 'ftpImport'])->name('ftp-image-import');

            Route::get('image-history', [ImageBulkImportController::class, 'history'])->name('image-history');
            Route::get('image-history/{id}', [ImageBulkImportController::class, 'showHistory'])->name('image-history.show');
            Route::get('image-history/{history}/download', [ImageBulkImportController::class, 'downloadFile'])->name('image-history.download');

        });

        /*
        |--------------------------------------------------------------------------
        | Settings (Attributes, Languages, Regions, Stores, Roles, Permissions)
        |--------------------------------------------------------------------------
        */
        Route::prefix('settings')->middleware('permission:settings')->group(function () {

            Route::resource('attributes', AttributeController::class);
            Route::resource('languages', LanguageController::class);
            Route::resource('regions', RegionController::class);

            Route::resource('roles', RoleController::class);
            Route::resource('permissions', PermissionController::class)->except(['show']);

            Route::get('roles/{role}/permissions', [RolePermissionController::class, 'edit'])->name('roles.permissions');
            Route::put('roles/{role}/permissions', [RolePermissionController::class, 'update'])->name('roles.permissions.update');

            Route::resource('stores', StoreController::class)->names('stores');

            // API credential management
            Route::post('stores/{store}/regenerate-credentials', [StoreController::class, 'regenerateCredentials'])
                ->name('stores.regenerate-credentials');

            Route::post('stores/{store}/toggle-api-status', [StoreController::class, 'toggleApiStatus'])
                ->name('stores.toggle-api-status');

            Route::get('stores/{store}/credentials', [StoreController::class, 'showCredentials'])
                ->name('stores.show-credentials');
            // ✅ Add this line for FTP Sources
            Route::resource('ftp-sources', FtpSourceController::class)->names('ftp-sources');
            Route::resource('users', UserController::class);
            Route::resource('vendors', VendorController::class)->except(['show']);
            Route::resource('manufacturers', ManufacturerController::class)->except(['show']);
            Route::resource('conditions', ConditionController::class)->except(['show']);
            Route::resource('price-stock-regions', PriceStockRegionController::class)->except(['show']);

        });

        /*
        |--------------------------------------------------------------------------
        | CSV Converter
        |--------------------------------------------------------------------------
        */
        Route::prefix('csv-converter')->name('csv-converter.')->middleware('permission:csv-converter')->group(function () {
            Route::get('/', [CsvConverterController::class, 'index'])->name('index');
            Route::post('/convert', [CsvConverterController::class, 'convert'])->name('convert');
            Route::get('/download/{id}', [CsvConverterController::class, 'download'])->name('download');
            Route::get('/history', [CsvConverterController::class, 'history'])->name('history');
        });

    }); // END ADMIN

}); // END AUTH

require __DIR__ . '/auth.php';
