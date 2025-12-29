<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Attribute;
use App\Models\ProductRegionData;
use App\Models\Language;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductBulkImportService
{
    private $chunkSize = 1000;
    private $attributes;
    private $attributeMap;
    private $englishLanguageId;
    private $regionId;
    
    private $stats = [
        'created' => 0,
        'updated' => 0,
        'skipped' => 0,
        'errors' => []
    ];

    public function __construct()
    {
        // Cache attributes configuration
        $this->attributes = Attribute::all();
        $this->attributeMap = $this->attributes->keyBy('code');
        
        // Get English language ID (assuming 'en' is English)
        $this->englishLanguageId = Language::where('code', 'en')->first()?->id;
    }

    /**
     * Import products from CSV file
     */
    public function importFromCsv(string $filePath, int $regionId): array
    {
        $this->regionId = $regionId;
        $this->resetStats();

        if (!file_exists($filePath)) {
            throw new \Exception("File not found: {$filePath}");
        }

        $handle = fopen($filePath, 'r');
        $headers = fgetcsv($handle);
        
        // Validate headers
        $this->validateHeaders($headers);

        $chunk = [];
        $rowNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;
            
            if (empty(array_filter($row))) {
                continue; // Skip empty rows
            }

            $chunk[] = array_combine($headers, $row);

            if (count($chunk) >= $this->chunkSize) {
                $this->processChunk($chunk);
                $chunk = [];
            }
        }

        // Process remaining chunk
        if (!empty($chunk)) {
            $this->processChunk($chunk);
        }

        fclose($handle);

        return $this->stats;
    }

    /**
     * Validate CSV headers match attributes
     */
    private function validateHeaders(array $headers): void
    {
        $requiredHeaders = ['sku'];
        $attributeCodes = $this->attributes->pluck('code')->toArray();
        
        $expectedHeaders = array_merge($requiredHeaders, $attributeCodes);
        
        // Convert headers to lowercase for comparison
        $headers = array_map('strtolower', $headers);
        
        if (!in_array('sku', $headers)) {
            throw new \Exception("CSV must contain 'sku' column");
        }
    }

    /**
     * Process a chunk of products
     */
    private function processChunk(array $chunk): void
    {
        DB::beginTransaction();
        
        try {
            $skus = array_column($chunk, 'sku');
            
            // Batch fetch existing data
            $existingProducts = $this->getExistingProducts($skus);
            $existingRegionData = $this->getExistingRegionData($existingProducts->pluck('id')->toArray());
            $lockedProducts = $existingRegionData->where('is_locked', true)->pluck('product_id')->toArray();
            
            // Categorize products
            $categorized = $this->categorizeProducts($chunk, $existingProducts, $existingRegionData, $lockedProducts);
            
            // Process each category
            $this->processNewProducts($categorized['new']);
            $this->processExistingWithoutRegion($categorized['existing_without_region'], $existingProducts);
            $this->processExistingWithRegion($categorized['existing_with_region'], $existingProducts);
            
            $this->stats['skipped'] += count($categorized['locked']);
            
            // SYNC TO FLAT TABLE
            $allProcessedProductIds = array_merge(
                array_map(fn($row) => $existingProducts[$row['sku']]->id ?? null, $categorized['new']),
                array_column($categorized['existing_without_region'], 'product_id'),
                array_column($categorized['existing_with_region'], 'product_id')
            );
            $allProcessedProductIds = array_filter($allProcessedProductIds);
            
            if (!empty($allProcessedProductIds)) {
                app(\App\Services\ProductFlatSyncService::class)
                    ->syncAfterImport($allProcessedProductIds, $this->regionId);
            }
            
            DB::commit();
            
            // COMPILE DASHBOARD STATS after successful import
            app(\App\Services\DashboardStatsService::class)->quickRefresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Bulk import chunk failed: ' . $e->getMessage());
            $this->stats['errors'][] = $e->getMessage();
        }
    }

    /**
     * Get existing products by SKUs
     */
    private function getExistingProducts(array $skus)
    {
        return Product::whereIn('sku', $skus)->get()->keyBy('sku');
    }

    /**
     * Get existing product region data
     */
    private function getExistingRegionData(array $productIds)
    {
        if (empty($productIds)) {
            return collect();
        }

        return ProductRegionData::whereIn('product_id', $productIds)
            ->where('region_id', $this->regionId)
            ->get()
            ->keyBy('product_id');
    }

    /**
     * Categorize products into different processing groups
     */
    private function categorizeProducts(array $chunk, $existingProducts, $existingRegionData, array $lockedProducts): array
    {
        $result = [
            'new' => [],
            'existing_without_region' => [],
            'existing_with_region' => [],
            'locked' => []
        ];

        foreach ($chunk as $row) {
            $sku = $row['sku'];
            
            if (!isset($existingProducts[$sku])) {
                // New product
                $result['new'][] = $row;
            } else {
                $productId = $existingProducts[$sku]->id;
                
                if (in_array($productId, $lockedProducts)) {
                    // Locked product - skip
                    $result['locked'][] = $row;
                } elseif (!isset($existingRegionData[$productId])) {
                    // Existing product without region data
                    $result['existing_without_region'][] = [
                        'row' => $row,
                        'product_id' => $productId
                    ];
                } else {
                    // Existing product with region data (unlocked)
                    $result['existing_with_region'][] = [
                        'row' => $row,
                        'product_id' => $productId
                    ];
                }
            }
        }

        return $result;
    }

    /**
     * Process new products
     */
    private function processNewProducts(array $products): void
    {
        if (empty($products)) {
            return;
        }

        // Bulk insert products
        $productsData = array_map(function($row) {
            return [
                'sku' => $row['sku'],
                'created_at' => now(),
                'updated_at' => now()
            ];
        }, $products);

        Product::insert($productsData);

        // Get inserted product IDs
        $skus = array_column($products, 'sku');
        $insertedProducts = Product::whereIn('sku', $skus)->get()->keyBy('sku');

        // Bulk insert product_region_data
        $regionData = [];
        foreach ($products as $row) {
            $productId = $insertedProducts[$row['sku']]->id;
            $regionData[] = [
                'product_id' => $productId,
                'region_id' => $this->regionId,
                'is_locked' => false,
                'created_at' => now(),
                'updated_at' => now()
            ];
        }
        ProductRegionData::insert($regionData);

        // Bulk insert attribute values
        foreach ($products as $row) {
            $productId = $insertedProducts[$row['sku']]->id;
            $this->insertProductValues($productId, $row);
        }

        $this->stats['created'] += count($products);
    }

    /**
     * Process existing products without region data
     */
    private function processExistingWithoutRegion(array $products, $existingProducts): void
    {
        if (empty($products)) {
            return;
        }

        // Bulk insert product_region_data
        $regionData = [];
        foreach ($products as $item) {
            $regionData[] = [
                'product_id' => $item['product_id'],
                'region_id' => $this->regionId,
                'is_locked' => false,
                'created_at' => now(),
                'updated_at' => now()
            ];
        }
        ProductRegionData::insert($regionData);

        // Bulk insert attribute values
        foreach ($products as $item) {
            $this->insertProductValues($item['product_id'], $item['row']);
        }

        $this->stats['created'] += count($products);
    }

    /**
     * Process existing products with region data (unlocked)
     */
    private function processExistingWithRegion(array $products, $existingProducts): void
    {
        if (empty($products)) {
            return;
        }

        $productIds = array_column($products, 'product_id');
        
        // Get locked fields for these products
        $lockedFields = $this->getLockedFields($productIds);

        foreach ($products as $item) {
            $productId = $item['product_id'];
            $row = $item['row'];
            
            $lockedAttributes = $lockedFields[$productId] ?? [];
            
            $this->updateProductValues($productId, $row, $lockedAttributes);
        }

        $this->stats['updated'] += count($products);
    }

    /**
     * Get locked fields for products
     */
    private function getLockedFields(array $productIds): array
    {
        $locked = [];
        
        $tables = ['varchar', 'text', 'int', 'decimal'];
        
        foreach ($tables as $table) {
            $tableName = "product_values_{$table}";
            
            // For region-specific attributes: check with actual region_id
            // For global attributes: check with region_id = 0
            $results = DB::table($tableName)
                ->join('attributes', 'attributes.id', '=', "{$tableName}.attribute_id")
                ->whereIn("{$tableName}.product_id", $productIds)
                ->where("{$tableName}.is_locked", true)
                ->where(function($query) use ($tableName) {
                    $query->where(function($q) use ($tableName) {
                        // Region-specific: match current region and language
                        $q->where('attributes.is_region_specific', true)
                          ->where("{$tableName}.region_id", $this->regionId)
                          ->where("{$tableName}.language_id", $this->englishLanguageId);
                    })
                    ->orWhere(function($q) use ($tableName) {
                        // Global attributes: region_id = 0, language_id = 0
                        $q->where('attributes.is_region_specific', false)
                          ->where("{$tableName}.region_id", 0)
                          ->where("{$tableName}.language_id", 0);
                    });
                })
                ->get(["{$tableName}.product_id", "{$tableName}.attribute_id"]);
            
            foreach ($results as $result) {
                if (!isset($locked[$result->product_id])) {
                    $locked[$result->product_id] = [];
                }
                $locked[$result->product_id][] = $result->attribute_id;
            }
        }

        return $locked;
    }

    /**
     * Insert product values for all attributes
     */
    private function insertProductValues(int $productId, array $row): void
    {
        $valuesByTable = [
            'varchar' => [],
            'text' => [],
            'int' => [],
            'decimal' => []
        ];

        foreach ($row as $columnName => $value) {
            if ($columnName === 'sku' || !isset($this->attributeMap[$columnName])) {
                continue;
            }

            $attribute = $this->attributeMap[$columnName];
            $backendType = $attribute->backend_type;
            
            // Region ID: 0 for global attributes, actual region_id for region-specific
            $regionId = $attribute->is_region_specific ? $this->regionId : 0;
            // Language ID: 0 for non-translatable, actual language_id for translatable
            $languageId = $attribute->is_translatable ? $this->englishLanguageId : 0;

            $valuesByTable[$backendType][] = [
                'product_id' => $productId,
                'attribute_id' => $attribute->id,
                'region_id' => $regionId,
                'language_id' => $languageId,
                'value' => $value,
                'is_locked' => false,
                'created_at' => now(),
                'updated_at' => now()
            ];
        }

        // Bulk insert for each table
        foreach ($valuesByTable as $table => $data) {
            if (!empty($data)) {
                DB::table("product_values_{$table}")->insert($data);
            }
        }
    }

    /**
     * Update product values (skip locked fields)
     */
    private function updateProductValues(int $productId, array $row, array $lockedAttributeIds): void
    {
        foreach ($row as $columnName => $value) {
            if ($columnName === 'sku' || !isset($this->attributeMap[$columnName])) {
                continue;
            }

            $attribute = $this->attributeMap[$columnName];
            
            // Skip if attribute is locked
            if (in_array($attribute->id, $lockedAttributeIds)) {
                continue;
            }

            $backendType = $attribute->backend_type;
            $tableName = "product_values_{$backendType}";
            
            // Region ID: 0 for global attributes, actual region_id for region-specific
            $regionId = $attribute->is_region_specific ? $this->regionId : 0;
            // Language ID: 0 for non-translatable, actual language_id for translatable
            $languageId = $attribute->is_translatable ? $this->englishLanguageId : 0;

            // Upsert (update or insert)
            DB::table($tableName)->updateOrInsert(
                [
                    'product_id' => $productId,
                    'attribute_id' => $attribute->id,
                    'region_id' => $regionId,
                    'language_id' => $languageId
                ],
                [
                    'value' => $value,
                    'updated_at' => now()
                ]
            );
        }
    }

    /**
     * Reset statistics
     */
    private function resetStats(): void
    {
        $this->stats = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => []
        ];
    }
}