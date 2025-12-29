<?php

namespace App\Services\Import;

use App\Models\Product;
use App\Models\Attribute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Handles product data processing and database operations
 */
class ProductProcessorService
{
    protected $measurementSystem;
    protected $regionId;
    protected $convertibleAttributes = ['weight', 'length', 'width', 'height', 'depth', 'diameter'];

    public function setContext(int $regionId, string $measurementSystem = 'kg_cm'): void
    {
        $this->regionId = $regionId;
        $this->measurementSystem = $measurementSystem;
    }

    /**
     * Process a chunk of products
     */
    public function processChunk(array $chunk, $attributes, int $languageId, array &$stats): void
    {
        $skus = array_column($chunk, 'sku');
        $uniqueSkus = array_unique($skus);

        DB::beginTransaction();
        try {
            // Preload existing data
            $existingProducts = $this->getExistingProducts($uniqueSkus);
            $existingRegionData = $this->getExistingRegionData($existingProducts->pluck('id')->toArray());

            $now = now();

            foreach ($chunk as $item) {
                $this->processSingleProduct(
                    $item,
                    $existingProducts,
                    $existingRegionData,
                    $attributes,
                    $languageId,
                    $stats,
                    $now
                );
            }

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            $stats['errors'][] = "Chunk processing failed: " . substr($e->getMessage(), 0, 200);
            Log::error('Chunk processing failed', [
                'error' => $e->getMessage(),
                'skus' => array_slice($skus, 0, 5)
            ]);
        }
    }

    /**
     * Process single product
     */
    private function processSingleProduct(
        array $item,
        $existingProducts,
        $existingRegionData,
        $attributes,
        int $languageId,
        array &$stats,
        $now
    ): void {
        $sku = $item['sku'];
        $row = $item['data'];
        $existingProduct = $existingProducts[$sku] ?? null;

        if (!$existingProduct) {
            // Create new product
            $productId = $this->createNewProduct($sku, $row, $attributes, $languageId, $now);
            if ($productId) {
                $stats['created']++;
                $stats['synced_products'][] = $productId;
            } else {
                $stats['skipped']++;
            }
        } else {
            // Update existing product
            $productId = $existingProduct->id;
            $existingRegion = $existingRegionData[$productId] ?? null;

            if (!$existingRegion) {
                $this->createProductRegionData($productId, $now);
                $this->processAttributeValues($productId, $sku, $row, $attributes, $languageId, $stats, $now);
                $stats['updated']++;
                $stats['synced_products'][] = $productId;
            } else {
                if (!$existingRegion->is_locked) {
                    $this->processAttributeValues($productId, $sku, $row, $attributes, $languageId, $stats, $now);
                    $stats['updated']++;
                    $stats['synced_products'][] = $productId;
                } else {
                    $stats['skipped']++;
                }
            }
        }
    }

    /**
     * Get existing products by SKUs
     */
    private function getExistingProducts(array $skus)
    {
        return DB::table('products')
            ->whereIn('sku', $skus)
            ->get(['id', 'sku'])
            ->keyBy('sku');
    }

    /**
     * Get existing region data for products
     */
    private function getExistingRegionData(array $productIds)
    {
        if (empty($productIds)) {
            return collect();
        }

        return DB::table('product_region_data')
            ->whereIn('product_id', $productIds)
            ->where('region_id', $this->regionId)
            ->get(['product_id', 'is_locked'])
            ->keyBy('product_id');
    }

    /**
     * Create new product with all related data
     */
    private function createNewProduct(string $sku, array $row, $attributes, int $languageId, $now): ?int
    {
        try {
            $productId = DB::table('products')->insertGetId([
                'sku' => $sku,
                'created_at' => $now,
                'updated_at' => $now
            ]);

            $this->createProductRegionData($productId, $now);
            $this->createAttributeValues($productId, $row, $attributes, $languageId, $now);

            return $productId;

        } catch (\Exception $e) {
            Log::error('Failed to create new product', [
                'sku' => $sku,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Create product region data
     */
    private function createProductRegionData(int $productId, $now): void
    {
        DB::table('product_region_data')->insert([
            'product_id' => $productId,
            'region_id' => $this->regionId,
            'is_locked' => false,
            'created_at' => $now,
            'updated_at' => $now
        ]);
    }

    /**
     * Process attribute values for product
     */
    private function processAttributeValues(
        int $productId,
        string $sku,
        array $row,
        $attributes,
        int $languageId,
        array &$stats,
        $now
    ): void {
        $valuesByTable = ['varchar' => [], 'text' => [], 'int' => [], 'decimal' => []];

        foreach ($row as $columnName => $value) {
            if ($columnName === 'sku' || !isset($attributes[$columnName])) {
                continue;
            }

            $attribute = $attributes[$columnName];
            $preparedValue = $this->prepareValue($value, $attribute->backend_type, $attribute->code);

            if ($preparedValue === null && $value !== '' && $value !== null) {
                continue;
            }

            $targetRegionId = $attribute->is_region_specific ? $this->regionId : 0;
            $targetLanguageId = $attribute->is_translatable ? $languageId : 0;

            $valuesByTable[$attribute->backend_type][] = [
                'product_id' => $productId,
                'attribute_id' => $attribute->id,
                'region_id' => $targetRegionId,
                'language_id' => $targetLanguageId,
                'value' => $preparedValue,
                'is_locked' => false,
                'created_at' => $now,
                'updated_at' => $now
            ];
        }

        $this->bulkUpsertValues($valuesByTable);
    }

    /**
     * Create initial attribute values for new products
     */
    private function createAttributeValues(int $productId, array $row, $attributes, int $languageId, $now): void
    {
        $valuesByTable = ['varchar' => [], 'text' => [], 'int' => [], 'decimal' => []];

        foreach ($row as $columnName => $value) {
            if ($columnName === 'sku' || !isset($attributes[$columnName])) {
                continue;
            }

            $attribute = $attributes[$columnName];
            $preparedValue = $this->prepareValue($value, $attribute->backend_type, $attribute->code);

            if ($preparedValue !== null) {
                $targetRegionId = $attribute->is_region_specific ? $this->regionId : 0;
                $targetLanguageId = $attribute->is_translatable ? $languageId : 0;

                $valuesByTable[$attribute->backend_type][] = [
                    'product_id' => $productId,
                    'attribute_id' => $attribute->id,
                    'region_id' => $targetRegionId,
                    'language_id' => $targetLanguageId,
                    'value' => $preparedValue,
                    'is_locked' => false,
                    'created_at' => $now,
                    'updated_at' => $now
                ];
            }
        }

        $this->bulkUpsertValues($valuesByTable);
    }

    /**
     * Bulk upsert values using INSERT ... ON DUPLICATE KEY UPDATE
     */
    private function bulkUpsertValues(array $valuesByTable): void
    {
        foreach ($valuesByTable as $table => $data) {
            if (empty($data)) {
                continue;
            }

            foreach (array_chunk($data, 100) as $batch) {
                try {
                    $tableName = "product_values_{$table}";
                    $columns = array_keys($batch[0]);
                    $placeholders = [];
                    $bindings = [];

                    foreach ($batch as $item) {
                        $placeholders[] = '(' . implode(',', array_fill(0, count($item), '?')) . ')';
                        $bindings = array_merge($bindings, array_values($item));
                    }

                    $columnsStr = implode(',', $columns);
                    $placeholdersStr = implode(',', $placeholders);
                    $updateStr = implode(',', array_map(
                        fn($col) => "{$col}=VALUES({$col})",
                        array_diff($columns, ['created_at'])
                    ));

                    $sql = "INSERT INTO {$tableName} ({$columnsStr}) VALUES {$placeholdersStr}
                            ON DUPLICATE KEY UPDATE {$updateStr}";

                    DB::statement($sql, $bindings);

                } catch (\Exception $e) {
                    Log::error('Failed to upsert batch', [
                        'table' => $table,
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }
    }

    /**
     * Prepare value with conversion if needed
     */
    private function prepareValue($value, string $backendType, string $attributeCode)
    {
        if ($value === '' || $value === null) {
            return null;
        }

        try {
            $sanitizedValue = Product::sanitizeUtf8Value($value);

            $preparedValue = match($backendType) {
                'varchar', 'text' => $sanitizedValue,
                'int' => is_numeric($sanitizedValue) ? (int) $sanitizedValue : null,
                'decimal' => is_numeric($sanitizedValue) ? (float) $sanitizedValue : null,
                default => $sanitizedValue
            };

            if ($preparedValue !== null && in_array($attributeCode, $this->convertibleAttributes)) {
                $preparedValue = $this->convertImportValue($preparedValue, $attributeCode);
            }

            return $preparedValue;

        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Convert import value to internal (KG/CM)
     */
    private function convertImportValue($value, string $code)
    {
        if ($this->measurementSystem === 'kg_cm') {
            return $value;
        }

        $isWeight = $code === 'weight';
        return $isWeight
            ? round($value / 2.20462, 4) // lbs to kg
            : round($value * 2.54, 4);   // inches to cm
    }
}
