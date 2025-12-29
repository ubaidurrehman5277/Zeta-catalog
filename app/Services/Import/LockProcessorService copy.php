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
