<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Dynamic flat sync service that works with any attributes
 */
class ProductFlatSyncService
{
    private $attributeMap;
    private $flatColumns;

    public function __construct()
    {
        // Cache ALL enabled attributes dynamically
        $this->attributeMap = DB::table('attributes')
            ->where('is_enabled', 1)
            ->get(['id', 'code', 'backend_type', 'is_region_specific', 'is_translatable'])
            ->keyBy('code');

        // Get actual flat table columns (excluding core columns)
        $this->flatColumns = $this->getFlatTableColumns();
    }

    /**
     * Get all columns in product_flat table
     */
    private function getFlatTableColumns(): array
    {
        $allColumns = Schema::getColumnListing('product_flat');

        // Exclude core/system columns
        $coreColumns = [
            'id', 'product_id', 'sku', 'region_id', 'is_locked',
            'region_name', 'measurement_system', 'created_at', 'updated_at'
        ];

        return array_diff($allColumns, $coreColumns);
    }

    /**
     * Full sync - rebuild entire flat table
     */
    public function fullSync(): array
    {
        $startTime = microtime(true);

        DB::beginTransaction();
        try {
            DB::table('product_flat')->truncate();

            $productRegions = DB::table('products as p')
                ->join('product_region_data as prd', 'p.id', '=', 'prd.product_id')
                ->join('data_regions as r', 'prd.region_id', '=', 'r.id')
                ->select('p.id as product_id', 'p.sku', 'prd.region_id', 'prd.is_locked',
                        'r.name as region_name', 'r.measurement_system')
                ->get();

            $chunks = $productRegions->chunk(1000);
            $synced = 0;

            foreach ($chunks as $chunk) {
                $flatData = [];

                foreach ($chunk as $pr) {
                    $flatData[] = $this->buildFlatRow($pr);
                }

                DB::table('product_flat')->insert($flatData);
                $synced += count($flatData);
            }

            DB::commit();

            $duration = round(microtime(true) - $startTime, 2);

            return [
                'success' => true,
                'synced' => $synced,
                'duration' => $duration
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Full flat sync failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Sync specific product for all its regions
     */
    public function syncProduct(int $productId): void
    {
        DB::beginTransaction();
        try {
            DB::table('product_flat')->where('product_id', $productId)->delete();

            $productRegions = DB::table('products as p')
                ->join('product_region_data as prd', 'p.id', '=', 'prd.product_id')
                ->join('data_regions as r', 'prd.region_id', '=', 'r.id')
                ->where('p.id', $productId)
                ->select('p.id as product_id', 'p.sku', 'prd.region_id', 'prd.is_locked',
                        'r.name as region_name', 'r.measurement_system')
                ->get();

            $flatData = [];
            foreach ($productRegions as $pr) {
                $flatData[] = $this->buildFlatRow($pr);
            }

            if (!empty($flatData)) {
                DB::table('product_flat')->insert($flatData);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Product flat sync failed for product_id {$productId}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Sync specific product-region combination
     */
    public function syncProductRegion(int $productId, int $regionId): void
    {
        DB::beginTransaction();
        try {
            DB::table('product_flat')
                ->where('product_id', $productId)
                ->where('region_id', $regionId)
                ->delete();

            $pr = DB::table('products as p')
                ->join('product_region_data as prd', 'p.id', '=', 'prd.product_id')
                ->join('data_regions as r', 'prd.region_id', '=', 'r.id')
                ->where('p.id', $productId)
                ->where('prd.region_id', $regionId)
                ->select('p.id as product_id', 'p.sku', 'prd.region_id', 'prd.is_locked',
                        'r.name as region_name', 'r.measurement_system')
                ->first();

            if ($pr) {
                $flatRow = $this->buildFlatRow($pr);
                DB::table('product_flat')->insert($flatRow);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Product-region flat sync failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Sync after bulk import
     */
    public function syncAfterImport(array $productIds, int $regionId): void
    {
        DB::beginTransaction();
        try {
            DB::table('product_flat')
                ->whereIn('product_id', $productIds)
                ->where('region_id', $regionId)
                ->delete();

            $productRegions = DB::table('products as p')
                ->join('product_region_data as prd', 'p.id', '=', 'prd.product_id')
                ->join('data_regions as r', 'prd.region_id', '=', 'r.id')
                ->whereIn('p.id', $productIds)
                ->where('prd.region_id', $regionId)
                ->select('p.id as product_id', 'p.sku', 'prd.region_id', 'prd.is_locked',
                        'r.name as region_name', 'r.measurement_system')
                ->get();

            $flatData = [];
            foreach ($productRegions as $pr) {
                $flatData[] = $this->buildFlatRow($pr);
            }

            if (!empty($flatData)) {
                foreach (array_chunk($flatData, 1000) as $batch) {
                    DB::table('product_flat')->insert($batch);
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Bulk flat sync failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Build flat row dynamically from EAV data
     */
    private function buildFlatRow($productRegion): array
    {
        $flatRow = [
            'product_id' => $productRegion->product_id,
            'sku' => $productRegion->sku,
            'region_id' => $productRegion->region_id,
            'is_locked' => $productRegion->is_locked,
            'region_name' => $productRegion->region_name,
            'measurement_system' => $productRegion->measurement_system,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // Fetch ALL attribute values dynamically
        foreach ($this->attributeMap as $code => $attr) {
            // Only process if column exists in flat table
            if (!in_array($code, $this->flatColumns)) {
                continue;
            }

            $value = $this->getAttributeValue(
                $productRegion->product_id,
                $attr->id,
                $attr->backend_type,
                $attr->is_region_specific ? $productRegion->region_id : 0,
                $attr->is_translatable ? 1 : 0
            );

            $flatRow[$code] = $value;
        }

        return $flatRow;
    }

    /**
     * Get attribute value from EAV with priority logic
     */
    private function getAttributeValue(int $productId, int $attrId, string $backendType, int $regionId, int $languageId)
    {
        $table = "product_values_{$backendType}";

        $value = DB::table($table)
            ->where('product_id', $productId)
            ->where('attribute_id', $attrId)
            ->where(function($q) use ($regionId) {
                $q->where('region_id', $regionId)
                  ->orWhere('region_id', 0);
            })
            ->whereIn('language_id', [0, 1])
            ->orderByRaw("CASE
                WHEN region_id = {$regionId} AND language_id = 1 THEN 1
                WHEN region_id = 0 AND language_id = 1 THEN 2
                WHEN region_id = {$regionId} AND language_id = 0 THEN 3
                WHEN region_id = 0 AND language_id = 0 THEN 4
                ELSE 5
            END")
            ->value('value');

        return $value;
    }
}
