<?php

namespace App\Services\Import;

use App\Models\Attribute;
use App\Models\Product;
use App\Models\ProductLockHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * Handles product lock/unlock operations
 */
class LockProcessorService
{
    protected $regionId;
    protected $action; // 'lock' or 'unlock'
    protected $userId;
    protected $options = [];

    public function setContext(int $regionId, string $action, int $userId, array $options = []): void
    {
        $this->regionId = $regionId;
        $this->action = $action;
        $this->userId = $userId;
        $this->options = $options;
    }

    /**
     * Process full lock chunk
     */
    public function processFullLockChunk(array $chunk, array &$stats): void
    {
        $lockValue = ($this->action === 'lock') ? 1 : 0;

        DB::beginTransaction();
        try {
            $processedProducts = [];

            foreach ($chunk as $item) {
                $sku = $item['sku'];
                $isLocked = $item['is_locked'];

                $product = Product::where('sku', $sku)->first();
                if (!$product) {
                    $stats['errors'][] = "SKU {$sku} not found";
                    $stats['skipped']++;
                    continue;
                }

                // Get all enabled attributes
                $attributes = Attribute::where('is_enabled', 1)->get();
                $valueTables = [
                    'varchar' => 'product_values_varchar',
                    'text' => 'product_values_text',
                    'int' => 'product_values_int',
                    'decimal' => 'product_values_decimal',
                ];

                // Update all attribute values for this product
                foreach ($attributes as $attribute) {
                    $tableName = $valueTables[$attribute->backend_type] ?? null;
                    if (!$tableName) continue;

                    $effectiveRegionId = $attribute->is_region_specific ? $this->regionId : 0;
                    $effectiveLanguageId = $attribute->is_translatable ? 1 : 0;

                    DB::table($tableName)->updateOrInsert(
                        [
                            'product_id' => $product->id,
                            'attribute_id' => $attribute->id,
                            'region_id' => $effectiveRegionId,
                            'language_id' => $effectiveLanguageId,
                        ],
                        [
                            'is_locked' => $isLocked,
                            'updated_at' => now(),
                        ]
                    );
                }

                // Update product_region_data
                DB::table('product_region_data')->updateOrInsert(
                    [
                        'product_id' => $product->id,
                        'region_id' => $this->regionId,
                    ],
                    [
                        'is_locked' => $isLocked,
                        'updated_at' => now(),
                    ]
                );

                $processedProducts[] = $product->id;
                $stats['processed']++;
            }

            // Log history
            if (!empty($processedProducts)) {
                $this->logLockHistory($processedProducts, [], 'full');
            }

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            $stats['errors'][] = "Chunk processing failed: " . substr($e->getMessage(), 0, 200);
            Log::error('Full lock chunk processing failed', [
                'error' => $e->getMessage(),
                'region_id' => $this->regionId
            ]);
        }
    }

    /**
     * Process field lock chunk
     */
    public function processFieldLockChunk(array $chunk, array &$stats): void
    {
        DB::beginTransaction();
        try {
            $processedProducts = [];
            $processedAttributes = [];

            foreach ($chunk as $item) {
                $sku = $item['sku'];
                $attributeCode = $item['attribute_code'];
                $isLocked = $item['is_locked'];

                $product = Product::where('sku', $sku)->first();
                $attribute = Attribute::where('code', $attributeCode)->where('is_enabled', 1)->first();

                if (!$product || !$attribute) {
                    $stats['errors'][] = "SKU {$sku} or Attribute {$attributeCode} not found";
                    $stats['skipped']++;
                    continue;
                }

                $tableName = match($attribute->backend_type) {
                    'varchar' => 'product_values_varchar',
                    'text' => 'product_values_text',
                    'int' => 'product_values_int',
                    'decimal' => 'product_values_decimal',
                    default => null,
                };

                if (!$tableName) {
                    $stats['errors'][] = "Invalid attribute type for {$attributeCode}";
                    $stats['skipped']++;
                    continue;
                }

                $effectiveRegionId = $attribute->is_region_specific ? $this->regionId : 0;
                $effectiveLanguageId = $attribute->is_translatable ? 1 : 0;

                DB::table($tableName)->updateOrInsert(
                    [
                        'product_id' => $product->id,
                        'attribute_id' => $attribute->id,
                        'region_id' => $effectiveRegionId,
                        'language_id' => $effectiveLanguageId,
                    ],
                    [
                        'is_locked' => $isLocked,
                        'updated_at' => now(),
                    ]
                );

                $processedProducts[] = $product->id;
                $processedAttributes[] = $attribute->id;
                $stats['processed']++;
            }

            // Log history
            if (!empty($processedProducts)) {
                $this->logLockHistory(
                    array_unique($processedProducts),
                    array_unique($processedAttributes),
                    'attribute-level'
                );
            }

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            $stats['errors'][] = "Chunk processing failed: " . substr($e->getMessage(), 0, 200);
            Log::error('Field lock chunk processing failed', [
                'error' => $e->getMessage(),
                'region_id' => $this->regionId
            ]);
        }
    }

    /**
     * Lock/unlock products (for manual UI operations)
     */
    public function lockProducts(array $productIds, int $regionId, string $action, int $userId, array $options = []): array
    {
        $this->setContext($regionId, $action, $userId, $options);

        $lockValue = ($action === 'lock') ? 1 : 0;
        $stats = ['processed' => 0, 'skipped' => 0, 'errors' => []];

        DB::beginTransaction();
        try {
            // Get all enabled attributes
            $attributes = Attribute::where('is_enabled', 1)->get();
            $valueTables = [
                'varchar' => 'product_values_varchar',
                'text' => 'product_values_text',
                'int' => 'product_values_int',
                'decimal' => 'product_values_decimal',
            ];

            // Update EAV tables with batch processing
            foreach ($attributes as $attribute) {
                $tableName = $valueTables[$attribute->backend_type] ?? null;
                if (!$tableName) continue;

                $effectiveRegionId = $attribute->is_region_specific ? $regionId : 0;
                $effectiveLanguageId = $attribute->is_translatable ? 1 : 0;

                foreach (array_chunk($productIds, 1000) as $batch) {
                    // Check existing records
                    $existingRecords = DB::table($tableName)
                        ->whereIn('product_id', $batch)
                        ->where('attribute_id', $attribute->id)
                        ->where('region_id', $effectiveRegionId)
                        ->where('language_id', $effectiveLanguageId)
                        ->pluck('product_id')
                        ->toArray();

                    $updateIds = $existingRecords;
                    $insertIds = array_diff($batch, $existingRecords);

                    // Bulk update
                    if (!empty($updateIds)) {
                        DB::table($tableName)
                            ->whereIn('product_id', $updateIds)
                            ->where('attribute_id', $attribute->id)
                            ->where('region_id', $effectiveRegionId)
                            ->where('language_id', $effectiveLanguageId)
                            ->update([
                                'is_locked' => $lockValue,
                                'updated_at' => now()
                            ]);
                    }

                    // Bulk insert
                    if (!empty($insertIds)) {
                        $insertData = [];
                        foreach ($insertIds as $productId) {
                            $insertData[] = [
                                'product_id' => $productId,
                                'attribute_id' => $attribute->id,
                                'region_id' => $effectiveRegionId,
                                'language_id' => $effectiveLanguageId,
                                'is_locked' => $lockValue,
                                'value' => null,
                                'updated_at' => now(),
                                'created_at' => now(),
                            ];
                        }

                        foreach (array_chunk($insertData, 500) as $insertChunk) {
                            DB::table($tableName)->insert($insertChunk);
                        }
                    }
                }
            }

            // Update product_region_data
            foreach (array_chunk($productIds, 1000) as $batch) {
                DB::table('product_region_data')
                    ->whereIn('product_id', $batch)
                    ->where('region_id', $regionId)
                    ->update([
                        'is_locked' => $lockValue,
                        'locked_by' => $lockValue ? $userId : null,
                        'locked_at' => $lockValue ? now() : null,
                        'updated_at' => now()
                    ]);
            }

            // Update product_flat
            foreach (array_chunk($productIds, 1000) as $batch) {
                DB::table('product_flat')
                    ->whereIn('product_id', $batch)
                    ->where('region_id', $regionId)
                    ->update([
                        'is_locked' => $lockValue,
                        'updated_at' => now()
                    ]);
            }

            // Clear cache
            Cache::forget("product_lock_stats_{$regionId}");

            // Log history
            $this->logLockHistory($productIds, [], 'full');

            $stats['processed'] = count($productIds);

            DB::commit();

            $message = ($action === 'lock')
                ? count($productIds) . ' products locked successfully.'
                : count($productIds) . ' products unlocked successfully.';

            return [
                'success' => true,
                'message' => $message,
                'stats' => $stats
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            $stats['errors'][] = $e->getMessage();
            Log::error('Lock products failed', [
                'error' => $e->getMessage(),
                'products' => count($productIds)
            ]);

            return [
                'success' => false,
                'message' => 'Operation failed: ' . $e->getMessage(),
                'stats' => $stats
            ];
        }
    }

    /**
     * Lock/unlock fields (for manual UI operations)
     */
    public function lockFields(int $productId, array $attributeIds, int $regionId, string $action, int $userId, array $options = []): array
    {
        $this->setContext($regionId, $action, $userId, $options);

        $lockValue = ($action === 'lock') ? 1 : 0;
        $stats = ['processed' => 0, 'skipped' => 0, 'errors' => []];

        DB::beginTransaction();
        try {
            $attributes = Attribute::whereIn('id', $attributeIds)->where('is_enabled', 1)->get();
            $valueTables = [
                'varchar' => 'product_values_varchar',
                'text' => 'product_values_text',
                'int' => 'product_values_int',
                'decimal' => 'product_values_decimal',
            ];

            foreach ($attributes as $attribute) {
                $tableName = $valueTables[$attribute->backend_type] ?? null;
                if (!$tableName) continue;

                $effectiveRegionId = $attribute->is_region_specific ? $regionId : 0;
                $effectiveLanguageId = $attribute->is_translatable ? 1 : 0;

                DB::table($tableName)->updateOrInsert(
                    [
                        'product_id' => $productId,
                        'attribute_id' => $attribute->id,
                        'region_id' => $effectiveRegionId,
                        'language_id' => $effectiveLanguageId,
                    ],
                    [
                        'is_locked' => $lockValue,
                        'updated_at' => now(),
                    ]
                );

                $stats['processed']++;
            }

            // Log history
            $this->logLockHistory([$productId], $attributeIds, 'attribute-level');

            DB::commit();

            $message = ($action === 'lock')
                ? count($attributeIds) . ' fields locked successfully.'
                : count($attributeIds) . ' fields unlocked successfully.';

            return [
                'success' => true,
                'message' => $message,
                'stats' => $stats
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            $stats['errors'][] = $e->getMessage();
            Log::error('Lock fields failed', [
                'error' => $e->getMessage(),
                'product' => $productId,
                'attributes' => count($attributeIds)
            ]);

            return [
                'success' => false,
                'message' => 'Operation failed: ' . $e->getMessage(),
                'stats' => $stats
            ];
        }
    }

    /**
     * Log lock history
     */
    private function logLockHistory(array $productIds, array $attributeIds, string $lockType): void
    {
        try {
            $onBehalfUser = null;
            if (!empty($this->options['on_behalf']) && !empty($this->options['on_behalf_user_id'])) {
                $onBehalfUser = \App\Models\User::find($this->options['on_behalf_user_id']);
            }

            ProductLockHistory::create([
                'locker_id' => $this->userId,
                'on_behalf_of_id' => $onBehalfUser?->id,
                'on_behalf_email' => $onBehalfUser?->email,
                'locked_at' => now(),
                'subject' => $this->options['subject'] ?? null,
                'message' => $this->options['message'] ?? null,
                'locked_products' => $productIds,
                'locked_attributes' => $attributeIds,
                'lock_type' => $lockType,
                'region_id' => $this->regionId,
                'action' => $this->action,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to log lock history', [
                'error' => $e->getMessage(),
                'products' => count($productIds),
                'attributes' => count($attributeIds)
            ]);
        }
    }
}
