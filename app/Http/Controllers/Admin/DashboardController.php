<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Models\Product;
use App\Models\Region;
use App\Models\User;
use App\Models\FtpSource;
use App\Models\Attribute;

class DashboardController extends Controller
{
    /**
     * Get all dashboard statistics in a single optimized query
     * Supports region filtering
     */
    public function getDashboardData(Request $request)
    {
        $regionId = $request->input('region_id', 'all');
        $cacheKey = "dashboard_stats_region_{$regionId}";

        // Cache for 5 minutes (adjust based on your needs)
        $data = Cache::remember($cacheKey, 300, function () use ($regionId) {
            return [
                'overview' => $this->getOverviewStats($regionId),
                'secondary_stats' => $this->getSecondaryStats($regionId),
                'data_completion' => $this->getDataCompletionStats($regionId),
                'locking_status' => $this->getLockingStats($regionId),
                'recent_activities' => $this->getRecentActivities($regionId),
                'recent_imports' => $this->getRecentImports($regionId),
            ];
        });

        return response()->json($data);
    }

    /**
     * Overview statistics (top 4 cards)
     */
    private function getOverviewStats($regionId)
    {
        // Total Regions
        $totalRegions = Region::where('status', 1)->count();

        // Total Products (region-specific or all)
        $totalProducts = $this->getProductCountByRegion($regionId);

        // Complete Products (all required fields filled)
        $completeProducts = $this->getCompleteProductsCount($regionId);

        // Total Users
        $totalUsers = User::count();

        return [
            'total_regions' => $totalRegions,
            'total_products' => $totalProducts,
            'complete_products' => $completeProducts,
            'completion_percentage' => $totalProducts > 0
                ? round(($completeProducts / $totalProducts) * 100, 1)
                : 0,
            'total_users' => $totalUsers,
        ];
    }

    /**
     * Secondary statistics (FTP stores, new products, locked products)
     */
    private function getSecondaryStats($regionId)
    {
        // FTP Stores (region-specific if filtered)
        $ftpStores = FtpSource::query()
            ->when($regionId !== 'all', function ($q) use ($regionId) {
                $q->where('region_id', $regionId);
            })
            ->count();

        // New Products Today
        $newProductsToday = Product::query()
            ->whereDate('created_at', today())
            ->when($regionId !== 'all', function ($q) use ($regionId) {
                $q->whereHas('regionData', function ($subQ) use ($regionId) {
                    $subQ->where('region_id', $regionId);
                });
            })
            ->count();

        // Locked Products Today
        $lockedProductsToday = DB::table('product_region_data')
            ->whereDate('updated_at', today())
            ->where('is_locked', 1)
            ->when($regionId !== 'all', function ($q) use ($regionId) {
                $q->where('region_id', $regionId);
            })
            ->count();

        return [
            'ftp_stores' => $ftpStores,
            'new_products_today' => $newProductsToday,
            'locked_products_today' => $lockedProductsToday,
        ];
    }

    /**
     * Data Completion Status by Attribute
     * Shows how many products have values for each attribute
     */
    private function getDataCompletionStats($regionId)
    {
        // Get all enabled attributes
        $attributes = Attribute::where('is_enabled', 1)
            ->orderBy('sort_order')
            ->get(['id', 'code', 'frontend_label', 'backend_type', 'is_region_specific', 'is_required']);

        $totalProducts = $this->getProductCountByRegion($regionId);
        $completionStats = [];

        foreach ($attributes as $attribute) {
            $table = $this->getValueTable($attribute->backend_type);
            if (!$table) continue;

            // Determine effective region_id for query
            $effectiveRegionId = $attribute->is_region_specific && $regionId !== 'all'
                ? $regionId
                : 0;

            // Count products with this attribute filled
            $filledCount = DB::table($table)
                ->where('attribute_id', $attribute->id)
                ->where('region_id', $effectiveRegionId)
                ->whereNotNull('value')
                ->when($regionId !== 'all' && !$attribute->is_region_specific, function ($q) use ($regionId) {
                    // For global attributes, still filter by products in this region
                    $q->whereIn('product_id', function ($subQ) use ($regionId) {
                        $subQ->select('product_id')
                            ->from('product_region_data')
                            ->where('region_id', $regionId);
                    });
                })
                ->distinct('product_id')
                ->count('product_id');

            $percentage = $totalProducts > 0 ? round(($filledCount / $totalProducts) * 100, 1) : 0;

            $completionStats[] = [
                'code' => $attribute->code,
                'label' => $attribute->frontend_label,
                'filled' => $filledCount,
                'total' => $totalProducts,
                'percentage' => $percentage,
                'is_required' => $attribute->is_required,
            ];
        }

        return $completionStats;
    }

    /**
     * Locking Status Statistics
     */
    private function getLockingStats($regionId)
    {
        $totalProducts = $this->getProductCountByRegion($regionId);

        // Full Product Locks (is_locked = 1 in product_region_data)
        $fullLocks = DB::table('product_region_data')
            ->where('is_locked', 1)
            ->when($regionId !== 'all', function ($q) use ($regionId) {
                $q->where('region_id', $regionId);
            })
            ->distinct('product_id')
            ->count('product_id');

        // Region-wise Locks (unique products from lock histories)
        $regionwiseLockData = DB::table('product_lock_histories')
            ->where('lock_type', 'regionwise')
            ->where('action', 'lock')
            ->when($regionId !== 'all', function ($q) use ($regionId) {
                $q->where('region_id', $regionId);
            })
            ->pluck('locked_products');

        $uniqueRegionwiseProducts = collect();
        foreach ($regionwiseLockData as $json) {
            $products = json_decode($json, true) ?? [];
            $uniqueRegionwiseProducts = $uniqueRegionwiseProducts->merge($products);
        }
        $regionwiseLocks = $uniqueRegionwiseProducts->unique()->count();

        // Attribute-level Locks (field locks)
        $attributeLocks = $this->getAttributeLevelLocks($regionId);

        // Unlocked Products
        $unlockedProducts = $totalProducts - $fullLocks;

        return [
            'full_locks' => $fullLocks,
            'full_locks_percentage' => $totalProducts > 0 ? round(($fullLocks / $totalProducts) * 100, 1) : 0,
            'regionwise_locks' => $regionwiseLocks,
            'regionwise_locks_percentage' => $totalProducts > 0 ? round(($regionwiseLocks / $totalProducts) * 100, 1) : 0,
            'attribute_locks' => $attributeLocks,
            'attribute_locks_percentage' => $totalProducts > 0 ? round(($attributeLocks / $totalProducts) * 100, 1) : 0,
            'unlocked_products' => $unlockedProducts,
            'unlocked_percentage' => $totalProducts > 0 ? round(($unlockedProducts / $totalProducts) * 100, 1) : 0,
            'total_locked' => $fullLocks + $regionwiseLocks + $attributeLocks,
        ];
    }

    /**
     * Get Recent Activities (last 10)
     */
    private function getRecentActivities($regionId)
    {
        // Combine multiple activity sources
        $activities = collect();

        // Product imports
        $imports = DB::table('import_histories')
            ->select(
                'id',
                'type',
                'filename as description',
                'created_at',
                DB::raw("'import' as activity_type"),
                'region_id',
                'status'
            )
            ->when($regionId !== 'all', function ($q) use ($regionId) {
                $q->where('region_id', $regionId);
            })
            ->latest('created_at')
            ->limit(5)
            ->get();

        // Product locks
        $locks = DB::table('product_lock_histories')
            ->join('users', 'product_lock_histories.locker_id', '=', 'users.id')
            ->select(
                'product_lock_histories.id',
                'product_lock_histories.lock_type',
                DB::raw("CONCAT(users.name, ' ', product_lock_histories.action, 'ed products') as description"),
                'product_lock_histories.created_at',
                DB::raw("'lock' as activity_type"),
                'product_lock_histories.region_id',
                'product_lock_histories.action as status'
            )
            ->when($regionId !== 'all', function ($q) use ($regionId) {
                $q->where('product_lock_histories.region_id', $regionId);
            })
            ->latest('product_lock_histories.created_at')
            ->limit(5)
            ->get();

        // Product updates (recent product modifications)
        $updates = DB::table('products')
            ->select(
                'id',
                'sku',
                DB::raw("CONCAT('Product ', sku, ' updated') as description"),
                'updated_at as created_at',
                DB::raw("'update' as activity_type"),
                DB::raw("NULL as region_id"),
                DB::raw("'completed' as status")
            )
            ->where('updated_at', '>=', now()->subDays(7))
            ->latest('updated_at')
            ->limit(5)
            ->get();

        // Merge and sort by date
        $activities = $activities
            ->concat($imports)
            ->concat($locks)
            ->concat($updates)
            ->sortByDesc('created_at')
            ->take(10)
            ->values();

        return $activities;
    }

    /**
     * Get Recent Imports (last 10)
     */
    private function getRecentImports($regionId)
    {
        return DB::table('import_histories')
            ->join('data_regions', 'import_histories.region_id', '=', 'data_regions.id')
            ->join('users', 'import_histories.user_id', '=', 'users.id')
            ->select(
                'import_histories.id',
                'import_histories.filename',
                'import_histories.type',
                'import_histories.status',
                'import_histories.created_at',
                'data_regions.name as region_name',
                'users.name as user_name',
                DB::raw("JSON_LENGTH(COALESCE(import_histories.success_log, '[]')) as success_count"),
                DB::raw("JSON_LENGTH(COALESCE(import_histories.error_log, '[]')) as error_count")
            )
            ->when($regionId !== 'all', function ($q) use ($regionId) {
                $q->where('import_histories.region_id', $regionId);
            })
            ->latest('import_histories.created_at')
            ->limit(10)
            ->get();
    }

    /**
     * Helper: Get product count by region
     */
    private function getProductCountByRegion($regionId)
    {
        if ($regionId === 'all') {
            return Product::count();
        }

        return DB::table('product_region_data')
            ->where('region_id', $regionId)
            ->distinct('product_id')
            ->count('product_id');
    }

    /**
     * Helper: Get complete products count
     * A product is "complete" if all required attributes are filled
     */
    private function getCompleteProductsCount($regionId)
    {
        // Get required attributes
        $requiredAttributes = Attribute::where('is_required', 1)
            ->where('is_enabled', 1)
            ->get(['id', 'backend_type', 'is_region_specific']);

        if ($requiredAttributes->isEmpty()) {
            return $this->getProductCountByRegion($regionId);
        }

        // Get all products for the region
        $productIds = $regionId === 'all'
            ? Product::pluck('id')
            : DB::table('product_region_data')
                ->where('region_id', $regionId)
                ->pluck('product_id');

        $completeCount = 0;

        foreach ($productIds as $productId) {
            $isComplete = true;

            foreach ($requiredAttributes as $attr) {
                $table = $this->getValueTable($attr->backend_type);
                if (!$table) continue;

                $effectiveRegionId = $attr->is_region_specific && $regionId !== 'all'
                    ? $regionId
                    : 0;

                $hasValue = DB::table($table)
                    ->where('product_id', $productId)
                    ->where('attribute_id', $attr->id)
                    ->where('region_id', $effectiveRegionId)
                    ->whereNotNull('value')
                    ->exists();

                if (!$hasValue) {
                    $isComplete = false;
                    break;
                }
            }

            if ($isComplete) {
                $completeCount++;
            }
        }

        return $completeCount;
    }

    /**
     * Helper: Get attribute-level locks count
     */
    private function getAttributeLevelLocks($regionId)
    {
        $tables = [
            'product_values_varchar',
            'product_values_text',
            'product_values_int',
            'product_values_decimal'
        ];

        $uniqueProducts = collect();
        foreach ($tables as $table) {
            $productIds = DB::table($table)
                ->where('is_locked', 1)
                ->when($regionId !== 'all', function ($q) use ($regionId) {
                    $q->where('region_id', $regionId);
                })
                ->pluck('product_id');

            $uniqueProducts = $uniqueProducts->merge($productIds);
        }

        return $uniqueProducts->unique()->count();
    }

    /**
     * Helper: Get value table name by backend type
     */
    private function getValueTable($backendType)
    {
        return match ($backendType) {
            'varchar' => 'product_values_varchar',
            'text' => 'product_values_text',
            'int' => 'product_values_int',
            'decimal' => 'product_values_decimal',
            default => null,
        };
    }

    /**
     * Clear dashboard cache (call this after data changes)
     */
    public function clearCache()
    {
        $regions = Region::pluck('id');

        Cache::forget('dashboard_stats_region_all');
        foreach ($regions as $regionId) {
            Cache::forget("dashboard_stats_region_{$regionId}");
        }

        return response()->json(['message' => 'Cache cleared successfully']);
    }
}
