<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Product;
use App\Models\Region;
use App\Models\User;
use App\Models\FtpSource;
use App\Models\Attribute;

/**
 * Pre-compile dashboard statistics for instant loading
 * Run after bulk imports, updates, or on schedule
 */
class DashboardStatsService
{
    /**
     * Compile stats for all regions + global
     */
    public function compileAll(): array
    {
        $startTime = microtime(true);

        try {
            DB::beginTransaction();

            // Use delete instead of truncate for better transactional behavior
            DB::table('dashboard_stats')->delete();

            $compiled = 0;

            // Compile for "all regions"
            $this->compileForRegion(0);
            $compiled++;

            // Compile for each region
            $regions = Region::where('status', 1)->pluck('id');
            foreach ($regions as $regionId) {
                $this->compileForRegion($regionId);
                $compiled++;
            }

            DB::commit();

            $duration = round(microtime(true) - $startTime, 2);

            return [
                'success' => true,
                'compiled' => $compiled,
                'duration' => $duration
            ];
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            Log::error('Dashboard stats compilation failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Compile stats for a specific region (0 = all regions)
     */
    public function compileForRegion(int $regionId): void
    {
        $regionFilter = $regionId === 0 ? 'all' : $regionId;

        $stats = [
            'region_id' => $regionId,
            // Overview
            'total_regions' => $this->getTotalRegions(),
            'total_products' => $this->getProductCountByRegion($regionFilter),
            'total_users' => User::count(),
            // Secondary stats
            'ftp_stores' => $this->getFtpStoresCount($regionFilter),
            'new_products_today' => $this->getNewProductsToday($regionFilter),
            'locked_products_today' => $this->getLockedProductsToday($regionFilter),
            // Compile complex stats
            'data_completion' => json_encode($this->getDataCompletionStats($regionFilter)),
            'recent_activities' => json_encode($this->getRecentActivities($regionFilter)),
            'recent_imports' => json_encode($this->getRecentImports($regionFilter)),
            'compiled_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // Calculate complete products (optimized)
        $completeProducts = $this->getCompleteProductsCount($regionFilter);
        $stats['complete_products'] = $completeProducts;
        $stats['completion_percentage'] = $stats['total_products'] > 0
            ? round(($completeProducts / $stats['total_products']) * 100, 2)
            : 0;

        // Calculate locking stats
        $lockingStats = $this->getLockingStats($regionFilter);
        $stats = array_merge($stats, $lockingStats);

        // Insert or update
        DB::table('dashboard_stats')->updateOrInsert(
            ['region_id' => $regionId],
            $stats
        );
    }

    /**
     * Quick refresh (updates only fast-changing stats)
     */
    public function quickRefresh(): void
    {
        $regions = [0]; // Start with "all"
        $regions = array_merge($regions, Region::where('status', 1)->pluck('id')->toArray());
        foreach ($regions as $regionId) {
            $regionFilter = $regionId === 0 ? 'all' : $regionId;
            DB::table('dashboard_stats')
                ->where('region_id', $regionId)
                ->update([
                    'new_products_today' => $this->getNewProductsToday($regionFilter),
                    'locked_products_today' => $this->getLockedProductsToday($regionFilter),
                    'recent_activities' => json_encode($this->getRecentActivities($regionFilter)),
                    'recent_imports' => json_encode($this->getRecentImports($regionFilter)),
                    'updated_at' => now(),
                ]);
        }
    }

    // ========== Statistics Methods ==========

    private function getTotalRegions(): int
    {
        return Region::where('status', 1)->count();
    }

    private function getProductCountByRegion($regionId): int
    {
        if ($regionId === 'all') {
            return Product::count();
        }
        return DB::table('product_region_data')
            ->where('region_id', $regionId)
            ->distinct('product_id')
            ->count('product_id');
    }

    private function getFtpStoresCount($regionId): int
    {
        return FtpSource::query()
            ->when($regionId !== 'all', function ($q) use ($regionId) {
                $q->where('region_id', $regionId);
            })
            ->count();
    }

    private function getNewProductsToday($regionId): int
    {
        return Product::query()
            ->whereDate('created_at', today())
            ->when($regionId !== 'all', function ($q) use ($regionId) {
                $q->whereHas('regionData', function ($subQ) use ($regionId) {
                    $subQ->where('region_id', $regionId);
                });
            })
            ->count();
    }

    private function getLockedProductsToday($regionId): int
    {
        return DB::table('product_region_data')
            ->whereDate('updated_at', today())
            ->where('is_locked', 1)
            ->when($regionId !== 'all', function ($q) use ($regionId) {
                $q->where('region_id', $regionId);
            })
            ->count();
    }

    /**
     * Optimized: Use joins instead of per-product loops
     */
    private function getCompleteProductsCount($regionId): int
    {
        $requiredAttributes = Attribute::where('is_required', 1)
            ->where('is_enabled', 1)
            ->get(['id', 'backend_type', 'is_region_specific']);

        if ($requiredAttributes->isEmpty()) {
            return $this->getProductCountByRegion($regionId);
        }

        // Start with products table (or distinct from product_region_data if filtered)
        $query = DB::table('products');

        if ($regionId !== 'all') {
            $query->join('product_region_data as prd', 'products.id', '=', 'prd.product_id')
                ->where('prd.region_id', $regionId)
                ->select('products.id'); // Ensure distinct products
        }

        foreach ($requiredAttributes as $attr) {
            $table = $this->getValueTable($attr->backend_type);
            if (!$table) continue;

            $alias = 'pv_' . $attr->id;
            $effectiveRegionId = ($attr->is_region_specific && $regionId !== 'all') ? $regionId : 0;

            $query->join("$table as $alias", function ($join) use ($alias, $attr, $effectiveRegionId) {
                $join->on("$alias.product_id", '=', 'products.id')
                    ->where("$alias.attribute_id", '=', $attr->id)
                    ->where("$alias.region_id", '=', $effectiveRegionId)
                    ->whereNotNull("$alias.value");
            });
        }

        return $query->distinct('products.id')->count('products.id');
    }

    private function getDataCompletionStats($regionId): array
    {
        $attributes = Attribute::where('is_enabled', 1)
            ->orderBy('sort_order')
            ->get(['id', 'code', 'frontend_label', 'backend_type', 'is_region_specific', 'is_required']);

        $totalProducts = $this->getProductCountByRegion($regionId);
        $completionStats = [];

        foreach ($attributes as $attribute) {
            $table = $this->getValueTable($attribute->backend_type);
            if (!$table) continue;

            $effectiveRegionId = $attribute->is_region_specific && $regionId !== 'all'
                ? $regionId
                : 0;

            $filledCount = DB::table($table)
                ->where('attribute_id', $attribute->id)
                ->where('region_id', $effectiveRegionId)
                ->whereNotNull('value')
                ->when($regionId !== 'all' && !$attribute->is_region_specific, function ($q) use ($regionId) {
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

    private function getLockingStats($regionId): array
    {
        $totalProducts = $this->getProductCountByRegion($regionId);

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

        $unlockedProducts = $totalProducts - $fullLocks;

        return [
            'full_locks' => $fullLocks,
            'full_locks_percentage' => $totalProducts > 0 ? round(($fullLocks / $totalProducts) * 100, 2) : 0,
            'regionwise_locks' => $regionwiseLocks,
            'regionwise_locks_percentage' => $totalProducts > 0 ? round(($regionwiseLocks / $totalProducts) * 100, 2) : 0,
            'attribute_locks' => $attributeLocks,
            'attribute_locks_percentage' => $totalProducts > 0 ? round(($attributeLocks / $totalProducts) * 100, 2) : 0,
            'unlocked_products' => $unlockedProducts,
            'unlocked_percentage' => $totalProducts > 0 ? round(($unlockedProducts / $totalProducts) * 100, 2) : 0,
            'total_locked' => $fullLocks + $regionwiseLocks + $attributeLocks,
        ];
    }

    private function getAttributeLevelLocks($regionId): int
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

    private function getRecentActivities($regionId): array
    {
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

        return $activities->toArray();
    }

    private function getRecentImports($regionId): array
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
            ->get()
            ->toArray();
    }

    private function getValueTable($backendType): ?string
    {
        return match ($backendType) {
            'varchar' => 'product_values_varchar',
            'text' => 'product_values_text',
            'int' => 'product_values_int',
            'decimal' => 'product_values_decimal',
            default => null,
        };
    }
}
