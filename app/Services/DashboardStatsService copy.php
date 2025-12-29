<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Product;
use App\Models\Region;
use App\Models\User;
use App\Models\Store;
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

        DB::beginTransaction();
        try {
            // Clear existing stats
            DB::table('dashboard_stats')->truncate();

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
            DB::rollBack();
            Log::error('Dashboard stats compilation failed: ' . $e->getMessage());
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

        // Calculate complete products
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
        return Store::query()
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

    private function getCompleteProductsCount($regionId): int
    {
        $requiredAttributes = Attribute::where('is_required', 1)
            ->where('is_enabled', 1)
            ->get(['id', 'backend_type', 'is_region_specific']);

        if ($requiredAttributes->isEmpty()) {
            return $this->getProductCountByRegion($regionId);
        }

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

                $effectiveRegionId = $attr->is_region_specific && $regionId !== 'all' ? $regionId : 0;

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

            $effectiveRegionId = $attribute->is_region_specific && $regionId !== 'all' ? $regionId : 0;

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

        $regionwiseLocks = DB::table('product_lock_histories')
            ->where('lock_type', 'regionwise')
            ->where('action', 'lock')
            ->when($regionId !== 'all', function ($q) use ($regionId) {
                $q->where('region_id', $regionId);
            })
            ->distinct('region_id')
            ->count();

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
        $tables = ['product_values_varchar', 'product_values_text', 'product_values_int', 'product_values_decimal'];
        $count = 0;

        foreach ($tables as $table) {
            $query = DB::table($table)
                ->where('is_locked', 1)
                ->when($regionId !== 'all', function ($q) use ($regionId) {
                    $q->where('region_id', $regionId);
                });

            $count += $query->distinct('product_id')->count('product_id');
        }

        return $count;
    }

    private function getRecentActivities($regionId): array
    {
        $activities = collect();

        $imports = DB::table('import_histories')
            ->select(
                'id', 'type', 'filename as description', 'created_at',
                DB::raw("'import' as activity_type"), 'region_id', 'status'
            )
            ->when($regionId !== 'all', fn($q) => $q->where('region_id', $regionId))
            ->latest('created_at')
            ->limit(5)
            ->get();

        $locks = DB::table('product_lock_histories')
            ->join('users', 'product_lock_histories.locker_id', '=', 'users.id')
            ->select(
                'product_lock_histories.id',
                DB::raw("CONCAT(users.name, ' ', product_lock_histories.action, 'ed products') as description"),
                'product_lock_histories.created_at',
                DB::raw("'lock' as activity_type")
            )
            ->when($regionId !== 'all', fn($q) => $q->where('product_lock_histories.region_id', $regionId))
            ->latest('product_lock_histories.created_at')
            ->limit(5)
            ->get();

        return $activities->concat($imports)->concat($locks)
            ->sortByDesc('created_at')
            ->take(10)
            ->values()
            ->toArray();
    }

    private function getRecentImports($regionId): array
    {
        return DB::table('import_histories')
            ->join('data_regions', 'import_histories.region_id', '=', 'data_regions.id')
            ->join('users', 'import_histories.user_id', '=', 'users.id')
            ->select(
                'import_histories.*',
                'data_regions.name as region_name',
                'users.name as user_name',
                DB::raw("JSON_LENGTH(COALESCE(import_histories.success_log, '[]')) as success_count")
            )
            ->when($regionId !== 'all', fn($q) => $q->where('import_histories.region_id', $regionId))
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
